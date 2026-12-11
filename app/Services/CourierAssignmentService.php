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
        private RouteService $routeService,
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
        $delivery = Delivery::with('order.items.food.restaurant')
            ->find($deliveryId);

        if (
            !$delivery ||
            $delivery->courier_id !== null ||
            $delivery->status !== 'pending'
        ) {
            return;
        }

        // Do not create another offer while one is pending.
        $hasPendingOffer = CourierDeliveryOffer::where(
            'delivery_id',
            $deliveryId
        )->where('status', 'pending')->exists();

        if ($hasPendingOffer) {
            return;
        }

        $restaurant = $delivery->order
            ?->items
            ->first()
            ?->food
            ?->restaurant;

        if (
            !$restaurant ||
            $restaurant->latitude === null ||
            $restaurant->longitude === null
        ) {
            return;
        }

        // Couriers who have already received this delivery offer.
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
                $route = $this->routeService->getDrivingRoute(
                    $location['latitude'],
                    $location['longitude'],
                    (float) $restaurant->latitude,
                    (float) $restaurant->longitude
                );

                $candidates[] = [
                    'profile_id' => $profile->id,
                    'user_id' => $profile->user_id,
                    'distance' => $route['distance_meters'],
                ];

            } catch (Throwable $e) {
                Log::warning('Courier route calculation failed.', [
                    'courier_id' => $profile->user_id,
                    'delivery_id' => $deliveryId,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        // Sort by shortest road distance.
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

        // Create a 30-second offer.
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

        // Schedule expiration after 30 seconds.
        ExpireCourierOffer::dispatch($offer->id)
            ->delay(now()->addSeconds(30));

        Log::info('Delivery offer sent to courier.', [
            'delivery_id' => $deliveryId,
            'courier_id' => $nearestCourier['user_id'],
            'offer_id' => $offer->id,
        ]);
    }
}
