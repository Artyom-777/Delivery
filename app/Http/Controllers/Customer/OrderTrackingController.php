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

        $restaurants = $order->items
            ->pluck('food.restaurant')
            ->filter()
            ->unique('id')
            ->values()
            ->map(fn ($restaurant) => [
                'id' => $restaurant->id,
                'name' => $restaurant->name,
                'latitude' => (float) $restaurant->latitude,
                'longitude' => (float) $restaurant->longitude,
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
            'courierLocation',
            'restaurants',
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
                $delivery->delivered_at !== null ||
                $delivery->status !== 'arrived_at_customer'
            ) {
                throw ValidationException::withMessages([
                    'order' => 'This order cannot be completed.',
                ]);
            }
    
            // Verify that the simulation has reached the customer.
            $position = $simulator->getCurrentPosition($delivery->id);
    
            if (
                !$position ||
                ($position['stage'] ?? null) !== 'arrived_customer' ||
                empty($position['arrived'])
            ) {
                throw ValidationException::withMessages([
                    'order' => 'The courier has not reached the customer yet.',
                ]);
            }
    
            // Complete delivery.
            $delivery->update([
                'status' => 'delivered',
                'delivered_at' => now(),
            ]);
    
            // Clear cart items, but keep the cart itself.
            \App\Models\Cart::where('user_id', $order->user_id)
                ->first()
                ?->items()
                ->delete();

                $lastPosition = Cache::get(
                    "delivery:{$delivery->id}:simulated_location"
                );
                
                if (
                    $lastPosition &&
                    isset($lastPosition['latitude'], $lastPosition['longitude'])
                ) {
                    // Preserve courier's latest location in Cache.
                    $courierLocationData = [
                        'courier_id' => $delivery->courier_id,
                        'latitude' => $lastPosition['latitude'],
                        'longitude' => $lastPosition['longitude'],
                        'recorded_at' => now()->toDateTimeString(),
                    ];
                
                    Cache::put(
                        "courier:{$delivery->courier_id}:latest_location",
                        $courierLocationData,
                        now()->addMinutes(2)
                    );
                
                    // Update courier's latest Database location.
                    CourierLocation::where('courier_id', $delivery->courier_id)
                        ->latest('recorded_at')
                        ->first()
                        ?->update([
                            'latitude' => $lastPosition['latitude'],
                            'longitude' => $lastPosition['longitude'],
                            'recorded_at' => now(),
                        ]);
                }
    
            // Remove delivery-specific cache entries.
            Cache::forget("delivery:{$delivery->id}:route");
            Cache::forget("delivery:{$delivery->id}:simulation");
            Cache::forget("delivery:{$delivery->id}:simulated_location");
            Cache::forget("delivery:{$delivery->id}:multi_stop_plan");

            // Remove empty directories from Laravel's file cache.
            $this->removeEmptyCacheDirectories(
                storage_path('framework/cache/data')
            );
    
            return response()->json([
                'success' => true,
                'message' => 'Order completed successfully.',
            ]);
        });
    }

    private function removeEmptyCacheDirectories(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }

        $items = scandir($directory);

        if ($items === false) {
            return;
        }

        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }

            $path = $directory . DIRECTORY_SEPARATOR . $item;

            if (is_dir($path) && !is_link($path)) {
                $this->removeEmptyCacheDirectories($path);
            }
        }

        // Remove this directory only if it is empty.
        $remainingItems = scandir($directory);

        if (
            $remainingItems !== false &&
            count($remainingItems) === 2
        ) {
            rmdir($directory);
        }
    }
    
}
