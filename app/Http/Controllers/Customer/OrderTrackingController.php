<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\CourierLocation;
use Illuminate\Support\Facades\Cache;
use App\Services\CourierMovementSimulator;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderTrackingController extends Controller
{
    public function show(Order $order)
    {
        // Customer can only view their own order.
        abort_unless($order->user_id === auth()->id(), 404);

        $order->load([
            'address',
            'items.food.restaurant',
            'delivery.courier',
        ]);

        $courierLocation = null;

        if ($order->delivery?->courier_id) {
            $courierLocation = CourierLocation::where(
                'courier_id',
                $order->delivery->courier_id
            )
                ->latest('recorded_at')
                ->first();
        }

        return view('customer.order-tracking', compact(
            'order',
            'courierLocation'
        ));
    }




    public function location(
        Order $order,
        CourierMovementSimulator $simulator
    ) {
        abort_unless($order->user_id === auth()->id(), 404);
    
        $delivery = $order->delivery;
    
        if (!$delivery || !$delivery->courier_id) {
            return response()->json([
                'success' => true,
                'status' => $order->status,
                'delivery_status' => $delivery?->status,
                'courier' => null,
                'route' => null,
            ]);
        }
    
        // Check whether a simulated route exists.
        $route = Cache::get(
            "delivery:{$delivery->id}:route"
        );
    
        if ($route) {
            $location = $simulator->getCurrentPosition(
                $delivery->id
            );
    
            return response()->json([
                'success' => true,
                'status' => $order->status,
                'delivery_status' => $delivery->status,
    
                'courier' => $location ? [
                    'latitude' => (float) $location['latitude'],
                    'longitude' => (float) $location['longitude'],
                    'arrived' => $location['arrived'],
                    'progress' => $location['progress'],
                    'stage' => $location['stage'] ?? 'moving',
                ] : null,
    
                'route' => [
                    'coordinates' => $route['coordinates'],
                    'distance_meters' => $route['distance_meters'],
                    'distance_km' => $route['distance_km'],
                    'duration_seconds' => $route['duration_seconds'],
                    'duration_minutes' => $route['duration_minutes'],
                ],
            ]);
        }
    
        // Fallback to real GPS location.
        $courierId = $delivery->courier_id;
    
        $locationKey = "courier:{$courierId}:latest_location";
    
        $location = Cache::get($locationKey);
    
        if (!$location) {
            $dbLocation = CourierLocation::where(
                'courier_id',
                $courierId
            )
                ->where('recorded_at', '>=', now()->subMinutes(2))
                ->latest('recorded_at')
                ->first();
    
            if ($dbLocation) {
                $location = [
                    'latitude' => $dbLocation->latitude,
                    'longitude' => $dbLocation->longitude,
                ];
            }
        }
    
        return response()->json([
            'success' => true,
            'status' => $order->status,
            'delivery_status' => $delivery->status,
    
            'courier' => $location ? [
                'latitude' => (float) $location['latitude'],
                'longitude' => (float) $location['longitude'],
                'arrived' => false,
                'progress' => null,
                'stage' => 'real_gps',
            ] : null,
    
            'route' => null,
        ]);
    }


public function confirmReceived(
    Order $order,
    CourierMovementSimulator $simulator
) {
    // Only the owner can confirm the order.
    abort_unless($order->user_id === auth()->id(), 404);

    return DB::transaction(function () use ($order, $simulator) {

        $lockedOrder = Order::whereKey($order->id)
            ->lockForUpdate()
            ->firstOrFail();

        $delivery = $lockedOrder->delivery()
            ->lockForUpdate()
            ->first();

        if (
            !$delivery ||
            !$delivery->courier_id ||
            $delivery->delivered_at !== null
        ) {
            throw ValidationException::withMessages([
                'order' => 'This order cannot be completed.',
            ]);
        }

        // Verify that the courier has reached the customer.
        $position = $simulator->getCurrentPosition($delivery->id);

        if (
            !$position ||
            ($position['stage'] ?? null) !== 'arrived' ||
            empty($position['arrived'])
        ) {
            throw ValidationException::withMessages([
                'order' => 'The courier has not reached the customer yet.',
            ]);
        }

        $latitude = $position['latitude'];
        $longitude = $position['longitude'];

        // Update the courier's first saved location record.
        $initialLocation = CourierLocation::where(
            'courier_id',
            $delivery->courier_id
        )
            ->oldest('recorded_at')
            ->first();

        if ($initialLocation) {
            $initialLocation->update([
                'latitude' => $latitude,
                'longitude' => $longitude,
                'recorded_at' => now(),
            ]);
        }

        // Complete delivery and order.
        $delivery->update([
            'status' => 'delivered',
            'delivered_at' => now(),
        ]);

        \App\Models\Cart::where('user_id', $order->user_id)
            ->first()
            ?->items()
            ->delete();

        // Remove all known cache entries belonging to this delivery.
        Cache::forget("delivery:{$delivery->id}:route");
        Cache::forget("delivery:{$delivery->id}:simulation");
        Cache::forget("delivery:{$delivery->id}:simulated_location");

        return response()->json([
            'success' => true,
            'message' => 'Order completed successfully.',
        ]);
    });
}

    
}
