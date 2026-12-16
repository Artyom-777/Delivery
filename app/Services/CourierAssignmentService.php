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
use App\Models\Order;
use App\Models\Payment;
use App\Jobs\RefundOrderPayment;

class CourierAssignmentService
{
    public function __construct(
        private MultiStopRouteService $multiStopRouteService,
        private CourierMovementSimulator $simulator
    ) {}

    public function assignPendingDeliveries(): void
    {
        Log::info('Courier assignment process started.');
        $deliveries = Delivery::query()
            ->whereNull('courier_id')
            ->where('status', 'pending')
            ->whereHas('order', function ($query) {
                $query->where('status', 'paid');
            })
            ->orderBy('created_at')
            ->get();
            Log::info('Pending deliveries check result.', [
                'count' => $deliveries->count(),
                'delivery_ids' => $deliveries->pluck('id')->all(),
            ]);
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

    $profiles = CourierProfile::query()
    ->where('approval_status', 'approved')
    ->where('is_available', true)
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

    // Keep only couriers within the allowed distance.
    $candidates = array_values(array_filter(
        $candidates,
        fn ($candidate) =>
            $candidate['distance'] >= 100 &&
            $candidate['distance'] <= 15000
    ));

    // Get all first-round offers.
    $roundOneOffers = CourierDeliveryOffer::where('delivery_id', $deliveryId)
        ->where('round', 1)
        ->get(['courier_id', 'status']);

    $roundOneOfferedIds = $roundOneOffers
        ->pluck('courier_id')
        ->unique()
        ->all();

    // Only expired first-round offers can be repeated.
    $roundOneExpiredIds = $roundOneOffers
        ->where('status', 'expired')
        ->pluck('courier_id')
        ->unique()
        ->all();

    // Get couriers who already received a second-round offer.
    $roundTwoOfferedIds = CourierDeliveryOffer::where('delivery_id', $deliveryId)
        ->where('round', 2)
        ->pluck('courier_id')
        ->unique()
        ->all();

    // First, offer to couriers who have never received an offer.
    $roundOneCandidates = array_values(array_filter(
        $candidates,
        fn ($candidate) =>
            !in_array($candidate['user_id'], $roundOneOfferedIds)
    ));

    $offerRound = 1;

    if (!empty($roundOneCandidates)) {
        $candidates = $roundOneCandidates;
    } else {
        // Second round: only couriers whose first offer expired.
        $candidates = array_values(array_filter(
            $candidates,
            fn ($candidate) =>
                in_array($candidate['user_id'], $roundOneExpiredIds) &&
                !in_array($candidate['user_id'], $roundTwoOfferedIds)
        ));

        $offerRound = 2;
    }

    foreach ($candidates as &$candidate) {
        $distance = $candidate['distance'];

        if ($distance <= 3000) {
            $candidate['group'] = 1;
        } elseif ($distance <= 8000) {
            $candidate['group'] = 2;
        } else {
            $candidate['group'] = 3;
        }
    }
    unset($candidate);

    // Sort by group first, then by distance.
    usort($candidates, function ($a, $b) {
        return ($a['group'] <=> $b['group'])
            ?: ($a['distance'] <=> $b['distance']);
    });

    $nearestCourier = $candidates[0] ?? null;

    if (!$nearestCourier) {

        Log::info('No eligible courier found for current round.', [
            'delivery_id' => $deliveryId,
            'round' => $offerRound,
        ]);
    
        // Do not cancel if no first-round offers were ever sent.
        if ($offerRound === 2) {
            $this->failDeliveryAndRefund($deliveryId);
        }
    
        return;
    }

    $offer = DB::transaction(function () use (
        $deliveryId,
        $nearestCourier,
        $offerRound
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
            'round' => $offerRound,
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


private function failDeliveryAndRefund(int $deliveryId): void
{
    $paymentId = DB::transaction(function () use ($deliveryId) {

        $delivery = Delivery::whereKey($deliveryId)
            ->lockForUpdate()
            ->first();

        if (
            !$delivery ||
            $delivery->courier_id !== null ||
            $delivery->status !== 'pending'
        ) {
            return null;
        }

        // Do not fail while an offer is still pending.
        $hasPendingOffer = CourierDeliveryOffer::where(
            'delivery_id',
            $deliveryId
        )->where('status', 'pending')->exists();

        if ($hasPendingOffer) {
            return null;
        }

        $order = Order::whereKey($delivery->order_id)
            ->lockForUpdate()
            ->first();

        if (!$order || $order->status !== 'paid') {
            return null;
        }

        $delivery->update([
            'status' => 'failed',
        ]);

        $order->update([
            'status' => 'cancelled',
        ]);

        $payment = Payment::where('order_id', $order->id)
            ->where('provider', 'stripe')
            ->whereIn('status', [
                'succeeded',
                'refund_pending',
                'refund_failed',
            ])
            ->latest()
            ->first();

        return $payment?->id;
    });

    if ($paymentId) {
        RefundOrderPayment::dispatch($paymentId);
    } else {
        Log::warning('Delivery failed, but no refundable payment was found.', [
            'delivery_id' => $deliveryId,
        ]);
    }
}


}
