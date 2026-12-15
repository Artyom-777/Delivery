<?php

namespace App\Services;

use App\Models\CourierProfile;
use App\Models\CourierLocation;
use App\Models\Delivery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Throwable;
use App\Models\CourierDeliveryOffer;
use App\Jobs\ExpireCourierOffer;

class CourierAssignmentService
{
    public function __construct(
        private MultiStopRouteService $multiStopRouteService,
        private CourierMovementSimulator $simulator
    ) {}

    public function assignPendingDeliveries(): void
    {
        $deliveries = Delivery::query()
            ->whereNull('courier_id')
            ->where('status', 'pending')
            ->whereHas('order', function ($query) {
                $query->where('status', 'paid');
            })
            ->orderBy('created_at')
            ->limit(20)
            ->get();
    
        foreach ($deliveries as $delivery) {
            $this->offerToNextCourier($delivery->id);
        }
    }


    private function getFreshLocation(int $courierId): ?array
    {
        $locationKey = "courier:{$courierId}:latest_location";
    
        // First, try Cache.
        $location = Cache::get($locationKey);
    
        if (
            is_array($location) &&
            isset(
                $location['latitude'],
                $location['longitude']
            )
        ) {
            return [
                'latitude' => (float) $location['latitude'],
                'longitude' => (float) $location['longitude'],
            ];
        }
    
        // If Cache has no location, get the latest one from Database.
        $location = CourierLocation::query()
            ->where('courier_id', $courierId)
            ->latest('recorded_at')
            ->first();
    
        if (!$location) {
            return null;
        }
    
        return [
            'latitude' => (float) $location->latitude,
            'longitude' => (float) $location->longitude,
        ];
    }
    

   
public function offerToNextCourier(int $deliveryId): void
{
    $delivery = Delivery::with([
        'order.address',
        'order.items.food.restaurant',
    ])->find($deliveryId);

    if (
        !$delivery ||
        $delivery->courier_id !== null ||
        $delivery->status !== 'pending'
    ) {
        return;
    }

    $hasPendingOffer = CourierDeliveryOffer::where(
        'delivery_id',
        $deliveryId
    )->where('status', 'pending')->exists();

    if ($hasPendingOffer) {
        return;
    }

    $customerAddress = $delivery->order?->address;

    if (
        !$customerAddress ||
        $customerAddress->latitude === null ||
        $customerAddress->longitude === null
    ) {
        Log::error('Customer address coordinates missing.', [
            'delivery_id' => $deliveryId,
        ]);

        return;
    }

    // Get every restaurant in this order.
    $restaurants = $delivery->order->items
        ->map(fn ($item) => $item->food?->restaurant)
        ->filter()
        ->unique('id')
        ->values();

    if ($restaurants->isEmpty()) {
        return;
    }

    foreach ($restaurants as $restaurant) {
        if (
            !$restaurant->is_active ||
            $restaurant->latitude === null ||
            $restaurant->longitude === null
        ) {
            Log::error('Restaurant is inactive or coordinates missing.', [
                'delivery_id' => $deliveryId,
                'restaurant_id' => $restaurant->id,
            ]);

            return;
        }
    }

    $restaurantPoints = $restaurants->map(fn ($restaurant) => [
        'id' => $restaurant->id,
        'latitude' => (float) $restaurant->latitude,
        'longitude' => (float) $restaurant->longitude,
    ])->all();

    // Couriers who already received this delivery offer.
    $previousCourierIds = CourierDeliveryOffer::where(
        'delivery_id',
        $deliveryId
    )->pluck('courier_id')->all();

    $profiles = CourierProfile::query()
        ->where('approval_status', 'approved')
        ->where('is_available', true)
        ->whereNotIn('user_id', $previousCourierIds)
        ->get();

    $candidates = [];

    foreach ($profiles as $profile) {

        $hasActiveDelivery = Delivery::where(
            'courier_id',
            $profile->user_id
        )
            ->whereNotNull('assigned_at')
            ->whereNull('delivered_at')
            ->exists();

        if ($hasActiveDelivery) {
            continue;
        }

        $location = $this->getFreshLocation($profile->user_id);

        if (!$location) {
            continue;
        }

        try {
            // Build the complete route from this courier's GPS.
            $routePlan = $this->multiStopRouteService->buildRoute(
                $restaurantPoints,
                $location,
                [
                    'latitude' => (float) $customerAddress->latitude,
                    'longitude' => (float) $customerAddress->longitude,
                ]
            );

            $candidates[] = [
                'user_id' => $profile->user_id,
                'distance' => $routePlan['total_distance_meters'],
            ];

        } catch (Throwable $e) {
            Log::warning('Courier multi-stop route calculation failed.', [
                'courier_id' => $profile->user_id,
                'delivery_id' => $deliveryId,
                'error' => $e->getMessage(),
            ]);
        }
    }

    // Select the courier with the shortest complete route.
    usort($candidates, fn ($a, $b) =>
        $a['distance'] <=> $b['distance']
    );

    $nearestCourier = $candidates[0] ?? null;

    if (!$nearestCourier) {
        Log::info('No available courier found.', [
            'delivery_id' => $deliveryId,
        ]);

        return;
    }

    $offer = DB::transaction(function () use (
        $deliveryId,
        $nearestCourier
    ) {
        $lockedDelivery = Delivery::whereKey($deliveryId)
            ->lockForUpdate()
            ->first();

        if (
            !$lockedDelivery ||
            $lockedDelivery->courier_id !== null ||
            $lockedDelivery->status !== 'pending'
        ) {
            return null;
        }

        $pendingOffer = CourierDeliveryOffer::where(
            'delivery_id',
            $deliveryId
        )->where('status', 'pending')->exists();

        if ($pendingOffer) {
            return null;
        }

        return CourierDeliveryOffer::create([
            'delivery_id' => $deliveryId,
            'courier_id' => $nearestCourier['user_id'],
            'status' => 'pending',
            'expires_at' => now()->addSeconds(30),
        ]);
    });

    if (!$offer) {
        return;
    }

    ExpireCourierOffer::dispatch($offer->id)
        ->delay(now()->addSeconds(30));

    Log::info('Multi-stop delivery offer sent.', [
        'delivery_id' => $deliveryId,
        'courier_id' => $nearestCourier['user_id'],
        'offer_id' => $offer->id,
    ]);
}

}
