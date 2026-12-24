<?php

namespace App\Http\Controllers;

use App\Models\CourierProfile;
use App\Models\Delivery;
use Illuminate\Http\Request;
use App\Models\CourierLocation;
use App\Services\CourierAssignmentService;
use App\Jobs\StartCustomerDelivery;
use Illuminate\Support\Facades\Cache;
use App\Models\CourierDeliveryOffer;
use Illuminate\Support\Facades\DB;
use App\Services\CourierMovementSimulator;
use Illuminate\Support\Facades\Log;
use App\Services\MultiStopRouteService;
use App\Models\DeliveryStop;

class CourierController extends Controller
{
    public function index()
    {
        $profile = CourierProfile::where('user_id', auth()->id())
            ->firstOrFail();
    
        $deliveries = Delivery::where('courier_id', auth()->id());
    
        $completedDeliveries = (clone $deliveries)
            ->whereNotNull('delivered_at')
            ->count();
    
        $todayDeliveries = (clone $deliveries)
            ->whereDate('delivered_at', today())
            ->count();
    
        $activeDelivery = (clone $deliveries)
            ->whereNull('delivered_at')
            ->whereNotNull('assigned_at')
            ->with('order')
            ->first();

        $pendingOffer = CourierDeliveryOffer::query()
            ->where('courier_id', auth()->id())
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->with([
                'delivery.order.items.food.restaurant',
            ])
            ->first();
    
        return view('courier.dashboard', compact(
            'profile',
            'completedDeliveries',
            'todayDeliveries',
            'activeDelivery',
            'pendingOffer'
        ));
    }
  
    public function toggleAvailability()
    {
        $courierId = auth()->id();
    
        $profile = CourierProfile::where('user_id', $courierId)
            ->firstOrFail();
    
        if ($profile->is_available) {
            $hasActiveDelivery = Delivery::where('courier_id', $courierId)
                ->whereNotNull('assigned_at')
                ->whereNull('delivered_at')
                ->exists();
    
            if ($hasActiveDelivery) {
                return back()->with(
                    'error',
                    'You cannot go Offline while you have an active delivery.'
                );
            }
        }
    
        $profile->is_available = ! $profile->is_available;
        $profile->save();
    
        $sessionKey = "courier:{$courierId}:location_session";
        $locationKey = "courier:{$courierId}:latest_location";
    
        if ($profile->is_available) {
    
            // Start a new GPS session.
            Cache::forget($locationKey);
            Cache::put($sessionKey, false);
    
        } else {
    
            // Clear temporary GPS data.
            Cache::forget($locationKey);
            Cache::forget($sessionKey);
        }
    
        return back()->with(
            'success',
            $profile->is_available
                ? 'You are now Online.'
                : 'You are now Offline.'
        );
    }


    public function profile()
    {
        $user = auth()->user();

        $profile = $user->courierProfile;

        return view('courier.profile', compact(
            'user',
            'profile'
        ));
    }

    public function updateProfile(Request $request)
    {
        $validated = $request->validate([
            'vehicle_type' => ['required', 'string', 'max:50'],
        ]);

        $profile = CourierProfile::where('user_id', auth()->id())
            ->firstOrFail();

        $profile->update($validated);

        return back()->with(
            'success',
            'Your profile has been updated successfully.'
        );
    }

    public function activeDelivery()
    {
        $activeDelivery = Delivery::where('courier_id', auth()->id())
            ->whereNotNull('assigned_at')
            ->whereNull('delivered_at')
            ->with([
                'order',
                'stops.restaurant',
            ])
            ->first();
    
        return view('courier.active-delivery', compact('activeDelivery'));
    }

    public function deliveryHistory()
    {
        $deliveries = Delivery::where('courier_id', auth()->id())
            ->whereNotNull('delivered_at')
            ->with('order')
            ->latest('delivered_at')
            ->paginate(10);

        return view('courier.delivery-history', compact('deliveries'));
    }

    public function updateLocation(Request $request)
    {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);
    
        $courierId = auth()->id();
    
        $profile = CourierProfile::where('user_id', $courierId)
            ->where('approval_status', 'approved')
            ->firstOrFail();
    
        if (!$profile->is_available) {
            return response()->json([
                'success' => false,
                'message' => 'You are currently Offline.',
            ], 403);
        }
    
        $sessionKey = "courier:{$courierId}:location_session";
        $locationKey = "courier:{$courierId}:latest_location";
    
        $locationData = [
            'courier_id' => $courierId,
            'latitude' => $validated['latitude'],
            'longitude' => $validated['longitude'],
            'recorded_at' => now()->toDateTimeString(),
        ];
    
        // Save the first GPS location of this Online session to Database.
        if (Cache::get($sessionKey) === false) {
    
            $location = CourierLocation::where('courier_id', $courierId)
                ->latest('recorded_at')
                ->first();
    
            if ($location) {
                $location->update([
                    'latitude' => $validated['latitude'],
                    'longitude' => $validated['longitude'],
                    'recorded_at' => now(),
                ]);
            } else {
                CourierLocation::create($locationData);
            }
    
            // Mark that the Database has been updated for this session.
            Cache::put($sessionKey, true);
        }
    
        // Update only Cache during normal GPS tracking.
        Cache::put(
            $locationKey,
            $locationData,
            now()->addMinutes(2)
        );
    
        return response()->json([
            'success' => true,
            'message' => 'Location updated successfully.',
            'location' => [
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
            ],
        ]);
    }
    
    public function acceptOffer(
        int $offerId,
        MultiStopRouteService $multiStopRouteService,
        CourierMovementSimulator $simulator
    ) {
        $courierId = auth()->id();
    
        $result = DB::transaction(function () use ($offerId, $courierId) {
    
            $offer = CourierDeliveryOffer::whereKey($offerId)
                ->lockForUpdate()
                ->first();
    
            if (
                !$offer ||
                $offer->courier_id !== $courierId ||
                $offer->status !== 'pending'
            ) {
                return 'invalid';
            }
    
            if ($offer->expires_at->isPast()) {
                $offer->update([
                    'status' => 'expired',
                    'responded_at' => now(),
                ]);
    
                return 'expired';
            }
    
            $delivery = Delivery::whereKey($offer->delivery_id)
                ->lockForUpdate()
                ->first();
    
            if (
                !$delivery ||
                $delivery->courier_id !== null ||
                $delivery->status !== 'pending'
            ) {
                return 'unavailable';
            }
    
            $hasActiveDelivery = Delivery::where('courier_id', $courierId)
                ->whereNotNull('assigned_at')
                ->whereNull('delivered_at')
                ->exists();
    
            if ($hasActiveDelivery) {
                return 'active_delivery';
            }
    
            $offer->update([
                'status' => 'accepted',
                'responded_at' => now(),
            ]);
    
            $delivery->update([
                'courier_id' => $courierId,
                'status' => 'assigned',
                'assigned_at' => now(),
            ]);
    
            // Cancel all other pending offers for this delivery.
            CourierDeliveryOffer::where('delivery_id', $delivery->id)
                ->where('id', '!=', $offer->id)
                ->where('status', 'pending')
                ->update([
                    'status' => 'cancelled',
                    'responded_at' => now(),
                ]);
    
            return $delivery->id;
        });
    
        if (!is_int($result)) {
            return response()->json([
                'success' => false,
                'message' => $result,
            ], 409);
        }
    
        return $this->prepareDeliveryRoute(
            $result,
            $courierId,
            $multiStopRouteService,
            $simulator
        );
    }

        
    private function prepareDeliveryRoute(
        int $deliveryId,
        int $courierId,
        MultiStopRouteService $multiStopRouteService,
        CourierMovementSimulator $simulator
    ) {
        try {
            $delivery = Delivery::with([
                'order.address',
                'order.items.food.restaurant',
            ])->findOrFail($deliveryId);

            $customerAddress = $delivery->order->address;

            if (
                !$customerAddress ||
                $customerAddress->latitude === null ||
                $customerAddress->longitude === null
            ) {
                throw new \RuntimeException(
                    'Customer address coordinates are missing.'
                );
            }

            // Get all restaurants from order items.
            $restaurants = $delivery->order->items
                ->map(fn ($item) => $item->food?->restaurant)
                ->filter()
                ->unique('id')
                ->values();

            if ($restaurants->isEmpty()) {
                throw new \RuntimeException(
                    'No restaurants found in this order.'
                );
            }

            foreach ($restaurants as $restaurant) {
                if (
                    !$restaurant->is_active ||
                    $restaurant->latitude === null ||
                    $restaurant->longitude === null
                ) {
                    throw new \RuntimeException(
                        'A restaurant is inactive or its location is missing.'
                    );
                }
            }

            // Always get courier's latest location from Database.
            $location = CourierLocation::where('courier_id', $courierId)
                ->latest('recorded_at')
                ->first();

            if (!$location) {
                throw new \RuntimeException(
                    'Courier location is unavailable in Database.'
                );
            }

            $latitude = (float) $location->latitude;
            $longitude = (float) $location->longitude;

            // Refresh courier's latest location in Cache using Database data.
            $courierLocationData = [
                'courier_id' => $courierId,
                'latitude' => $latitude,
                'longitude' => $longitude,
                'recorded_at' => now()->toDateTimeString(),
            ];

            Cache::put(
                "courier:{$courierId}:latest_location",
                $courierLocationData,
                now()->addMinutes(2)
            );

            $restaurantPoints = $restaurants->map(fn ($restaurant) => [
                'id' => $restaurant->id,
                'latitude' => (float) $restaurant->latitude,
                'longitude' => (float) $restaurant->longitude,
            ])->all();

            // Build complete route:
            // Courier -> all restaurants -> Customer.
            $routePlan = $multiStopRouteService->buildRoute(
                $restaurantPoints,
                [
                    'latitude' => (float) $latitude,
                    'longitude' => (float) $longitude,
                ],
                [
                    'latitude' => (float) $customerAddress->latitude,
                    'longitude' => (float) $customerAddress->longitude,
                ]
            );

            // Save all restaurant stops in database.
            DB::transaction(function () use ($delivery, $routePlan) {

                $delivery->stops()->delete();

                foreach ($routePlan['stops'] as $index => $stop) {
                    $delivery->stops()->create([
                        'restaurant_id' => $stop['id'],
                        'sequence' => $index + 1,
                        'status' => 'pending',
                    ]);
                }
            });

            // Save complete route for tracking.
            $combinedRoute = [
                'coordinates' => $routePlan['coordinates'],
                'distance_meters' => $routePlan['total_distance_meters'],
                'distance_km' => round(
                    $routePlan['total_distance_meters'] / 1000,
                    2
                ),
                'legs' => $routePlan['legs'],
                'stops' => $routePlan['stops'],
            ];  

            Cache::put(
                "delivery:{$delivery->id}:route",
                $combinedRoute,
                now()->addHours(2)
            );

            // Save route plan for multi-stop simulation.
            Cache::put(
                "delivery:{$delivery->id}:multi_stop_plan",
                $routePlan,
                now()->addHours(2)
            );

            $simulator->startMultiStopJourney(
                $delivery->id,
                $routePlan['legs']
            );

        } catch (\Throwable $e) {

            Log::error('Multi-stop courier route creation failed.', [
                'delivery_id' => $deliveryId,
                'courier_id' => $courierId,
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'success' => true,
                'tracking_ready' => false,
                'message' => 'Delivery accepted, but route creation failed.',
            ]);
        }

        return response()->json([
            'success' => true,
            'tracking_ready' => true,
            'route_ready' => true,
            'message' => 'Delivery accepted and all restaurant stops created.',
        ]);
    }

    public function restaurantArrived(
        Delivery $delivery,
        CourierMovementSimulator $simulator
    ) {
        DB::transaction(function () use ($delivery, $simulator) {

            $lockedDelivery = Delivery::whereKey($delivery->id)
                ->where('courier_id', auth()->id())
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $lockedDelivery->delivered_at !== null ||
                !in_array($lockedDelivery->status, ['assigned', 'at_restaurant'])
            ) {
                abort(409, 'Delivery is not awaiting restaurant arrival.');
            }

            // Get the courier's simulated position.
            $position = $simulator->getCurrentPosition($lockedDelivery->id);

            if (
                !$position ||
                ($position['stage'] ?? null) !== 'waiting_at_restaurant'
            ) {
                abort(409, 'You have not reached the restaurant yet.');
            }

            $restaurantId = $position['restaurant_id'] ?? null;

            if (!$restaurantId) {
                abort(409, 'Current restaurant was not identified.');
            }

            // Find the next restaurant stop.
            $stop = DeliveryStop::where('delivery_id', $lockedDelivery->id)
                ->where('restaurant_id', $restaurantId)
                ->lockForUpdate()
                ->firstOrFail();

            $nextStop = DeliveryStop::where('delivery_id', $lockedDelivery->id)
                ->where('status', '!=', 'picked_up')
                ->orderBy('sequence')
                ->first();

            if (!$nextStop || $nextStop->id !== $stop->id) {
                abort(409, 'This is not the next restaurant stop.');
            }

            if ($stop->status !== 'pending') {
                abort(409, 'Restaurant arrival already confirmed.');
            }

            // Update the individual restaurant stop.
            $stop->update([
                'status' => 'arrived',
                'arrived_at' => now(),
            ]);

            // Update the overall delivery status.
            $lockedDelivery->update([
                'status' => 'at_restaurant',
                'restaurant_arrived_at' => now(),
            ]);
        });

        return response()->json([
            'success' => true,
            'message' => 'Restaurant arrival confirmed.',
        ]);
    }

    public function confirmStopPickup(
        Delivery $delivery,
        DeliveryStop $stop,
        CourierMovementSimulator $simulator
    ) {
        $result = DB::transaction(function () use (
            $delivery,
            $stop,
            $simulator
        ) {
            $lockedDelivery = Delivery::whereKey($delivery->id)
                ->where('courier_id', auth()->id())
                ->lockForUpdate()
                ->firstOrFail();

            if (
                $lockedDelivery->delivered_at !== null ||
                $lockedDelivery->status !== 'at_restaurant'
            ) {
                abort(409, 'Delivery is not at a restaurant.');
            }

            $lockedStop = DeliveryStop::whereKey($stop->id)
                ->where('delivery_id', $lockedDelivery->id)
                ->lockForUpdate()
                ->firstOrFail();

            // Check that this is the next restaurant.
            $nextStop = DeliveryStop::where(
                'delivery_id',
                $lockedDelivery->id
            )
                ->where('status', '!=', 'picked_up')
                ->orderBy('sequence')
                ->first();

            if (!$nextStop || $nextStop->id !== $lockedStop->id) {
                abort(409, 'This is not the next restaurant.');
            }

            if ($lockedStop->status !== 'arrived') {
                abort(409, 'You must confirm arrival first.');
            }

            // Verify the simulator is waiting at this restaurant.
            $position = $simulator->getCurrentPosition(
                $lockedDelivery->id
            );

            if (
                !$position ||
                ($position['stage'] ?? null) !== 'waiting_at_restaurant' ||
                (int) ($position['restaurant_id'] ?? 0) !==
                    (int) $lockedStop->restaurant_id
            ) {
                abort(409, 'Courier has not reached this restaurant.');
            }

            // Confirm food pickup.
            $lockedStop->update([
                'status' => 'picked_up',
                'picked_up_at' => now(),
            ]);

            // Start the next route leg.
            $newPosition = $simulator->advanceToNextLeg(
                $lockedDelivery->id
            );

            // If there is no next restaurant, the courier is going
            // to the customer.
            if ($newPosition['restaurant_id'] === null) {
                $lockedDelivery->update([
                    'status' => 'on_the_way',
                    'picked_up_at' => now(),
                ]);
            } else {
                // Prepare for the next restaurant.
                $lockedDelivery->update([
                    'status' => 'assigned',
                    'restaurant_arrived_at' => null,
                ]);
            }

            return [
                'stop_id' => $lockedStop->id,
                'position' => $newPosition,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Restaurant pickup confirmed.',
            'stop_id' => $result['stop_id'],
            'next_position' => $result['position'],
        ]);
    }
   
    public function customerArrived(
        Delivery $delivery,
        CourierMovementSimulator $simulator
    ) {
        $delivery = Delivery::whereKey($delivery->id)
            ->where('courier_id', auth()->id())
            ->firstOrFail();

        if ($delivery->status !== 'on_the_way') {
            return response()->json([
                'success' => false,
                'message' => 'Delivery is not on the way.',
            ], 409);
        }

        // All restaurant stops must be picked up.
        $hasPendingStops = DeliveryStop::where(
            'delivery_id',
            $delivery->id
        )
            ->where('status', '!=', 'picked_up')
            ->exists();

        if ($hasPendingStops) {
            return response()->json([
                'success' => false,
                'message' => 'Not all restaurant pickups are completed.',
            ], 409);
        }

        $position = $simulator->getCurrentPosition($delivery->id);

        if (
            !$position ||
            ($position['stage'] ?? null) !== 'arrived_customer' ||
            !($position['arrived'] ?? false)
        ) {
            return response()->json([
                'success' => false,
                'message' => 'You have not reached the customer yet.',
            ], 409);
        }

        $delivery->update([
            'status' => 'arrived_at_customer',
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Customer arrival confirmed.',
        ]);
    }

    public function rejectOffer(
        int $offerId,
        CourierAssignmentService $assignmentService
    ) {
        $deliveryId = DB::transaction(function () use ($offerId) {
    
            $offer = CourierDeliveryOffer::whereKey($offerId)
                ->lockForUpdate()
                ->first();
    
            if (
                !$offer ||
                $offer->courier_id !== auth()->id() ||
                $offer->status !== 'pending'
            ) {
                return null;
            }
    
            $offer->update([
                'status' => 'rejected',
                'responded_at' => now(),
            ]);
    
            return $offer->delivery_id;
        });
    
        if (!$deliveryId) {
            return response()->json([
                'success' => false,
                'message' => 'Offer is no longer available.',
            ], 409);
        }
    
        $assignmentService->offerToNextCourier($deliveryId);
    
        return response()->json([
            'success' => true,
            'message' => 'Offer rejected.',
        ]);
    }

        public function checkPendingOffer()
    {
        $offer = CourierDeliveryOffer::query()
            ->where('courier_id', auth()->id())
            ->where('status', 'pending')
            ->where('expires_at', '>', now())
            ->with('delivery.order.items.food.restaurant')
            ->first();

        if (!$offer) {
            return response()->json([
                'success' => true,
                'offer' => null,
            ]);
        }

        $restaurant = $offer->delivery
            ->order
            ->items
            ->first()
            ?->food
            ?->restaurant;

        return response()->json([
            'success' => true,
            'offer' => [
                'id' => $offer->id,
                'delivery_id' => $offer->delivery_id,
                'restaurant_name' => $restaurant?->name ?? 'N/A',
                'expires_at' => $offer->expires_at->timestamp,
                'accept_url' => route('courier.offers.accept', $offer->id),
                'reject_url' => route('courier.offers.reject', $offer->id),
            ],
        ]);
    }

    public function deliveryProgress(
        Delivery $delivery,
        CourierMovementSimulator $simulator
    ) {
        $delivery = Delivery::whereKey($delivery->id)
            ->where('courier_id', auth()->id())
            ->with(['order.items.food.restaurant'])
            ->firstOrFail();
    
        $position = $simulator->getCurrentPosition($delivery->id);
    
        $countdownRemaining = 0;
    
        if (
            $delivery->status === 'at_restaurant' &&
            $delivery->restaurant_arrived_at
        ) {
            $elapsed = $delivery->restaurant_arrived_at
                ->diffInSeconds(now());
    
            $countdownRemaining = max(0, 5 - $elapsed);
        }
    
        $restaurants = $delivery->order?->items
        ->map(fn ($item) => $item->food?->restaurant)
        ->filter()
        ->unique('id')
        ->values();

        $endpoints = $simulator->getJourneyEndpoints($delivery->id);
    
        return response()->json([
            'success' => true,
            'status' => $delivery->status,
            'stage' => $position['stage'] ?? null,
            'progress' => $position['progress'] ?? 0,
            'countdown_remaining' => $countdownRemaining,
    
            'courier' => [
                'latitude' => $position['latitude'] ?? null,
                'longitude' => $position['longitude'] ?? null,
            ],
    
            'restaurants' => $restaurants->map(fn ($restaurant) => [
                'id' => $restaurant->id,
                'name' => $restaurant->name,
                'latitude' => $restaurant->latitude,
                'longitude' => $restaurant->longitude,
            ])->values(),

            'customer' => [
                'latitude' => $endpoints['customer']['latitude'] ?? null,
                'longitude' => $endpoints['customer']['longitude'] ?? null,
            ],
        ]);
    }
        
}