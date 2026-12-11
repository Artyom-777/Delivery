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
use App\Services\RouteService;
use App\Services\CourierMovementSimulator;
use Illuminate\Support\Facades\Log;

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
            ->with('order')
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
        if (!Cache::get($sessionKey)) {
    
            $location = CourierLocation::create($locationData);
    
            Cache::put($sessionKey, $location->id);
        }
    
        // Update the latest GPS location in Cache.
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
        RouteService $routeService,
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
    
            return $delivery->id;
        });
    
        if (!is_int($result)) {
            return response()->json([
                'success' => false,
                'message' => $result,
            ], 409);
        }
    
        try {
            $delivery = Delivery::with([
                'order.address',
                'order.items.food.restaurant',
            ])->findOrFail($result);
    
            $restaurant = $delivery->order
                ->items
                ->first()
                ?->food
                ?->restaurant;
    
            $customerAddress = $delivery->order->address;
    
            if (
                !$restaurant ||
                $restaurant->latitude === null ||
                $restaurant->longitude === null
            ) {
                throw new \RuntimeException(
                    'Restaurant location is missing.'
                );
            }
    
            if (
                !$customerAddress ||
                $customerAddress->latitude === null ||
                $customerAddress->longitude === null
            ) {
                throw new \RuntimeException(
                    'Customer address coordinates are missing.'
                );
            }
    
            // Get courier's latest location.
            $location = Cache::get(
                "courier:{$courierId}:latest_location"
            );
    
            if (!$location) {
                $location = CourierLocation::where(
                    'courier_id',
                    $courierId
                )
                    ->latest('recorded_at')
                    ->first();
            }
    
            $latitude = data_get($location, 'latitude');
            $longitude = data_get($location, 'longitude');
    
            if ($latitude === null || $longitude === null) {
                throw new \RuntimeException(
                    'Courier location is unavailable.'
                );
            }
    
            // ROUTE 1: Courier -> Restaurant.
            $restaurantRoute = $routeService->getDrivingRoute(
                (float) $latitude,
                (float) $longitude,
                (float) $restaurant->latitude,
                (float) $restaurant->longitude
            );
    
            // ROUTE 2: Restaurant -> Customer.
            $customerRoute = $routeService->getDrivingRoute(
                (float) $restaurant->latitude,
                (float) $restaurant->longitude,
                (float) $customerAddress->latitude,
                (float) $customerAddress->longitude
            );
    
            // Combine both routes for the map polyline.
            $combinedCoordinates = array_merge(
                $restaurantRoute['coordinates'],
                array_slice($customerRoute['coordinates'], 1)
            );
    
            $combinedRoute = [
                'coordinates' => $combinedCoordinates,
    
                'distance_meters' =>
                    $restaurantRoute['distance_meters'] +
                    $customerRoute['distance_meters'],
    
                'distance_km' => round(
                    (
                        $restaurantRoute['distance_meters'] +
                        $customerRoute['distance_meters']
                    ) / 1000,
                    2
                ),
    
                'duration_seconds' =>
                    $restaurantRoute['duration_seconds'] +
                    $customerRoute['duration_seconds'],
    
                'duration_minutes' => (int) ceil(
                    (
                        $restaurantRoute['duration_seconds'] +
                        $customerRoute['duration_seconds']
                    ) / 60
                ),
            ];
    
            // Save combined route for customer tracking map.
            Cache::put(
                "delivery:{$delivery->id}:route",
                $combinedRoute,
                now()->addHours(2)
            );
    
            // Start the two-stage simulation.
            $simulator->startJourney(
                $delivery->id,
                $restaurantRoute['coordinates'],
                $customerRoute['coordinates'],
                60, // Courier -> Restaurant: 60 seconds
                60, // Restaurant -> Customer: 60 seconds
                5   // Waiting at restaurant: 5 seconds
            );
    
        } catch (\Throwable $e) {
            Log::error('Courier journey simulation failed.', [
                'delivery_id' => $result,
                'courier_id' => $courierId,
                'error' => $e->getMessage(),
            ]);
    
            return response()->json([
                'success' => true,
                'tracking_ready' => false,
                'message' => 'Delivery accepted, but tracking could not be started.',
            ]);
        }
    
        return response()->json([
            'success' => true,
            'tracking_ready' => true,
            'message' => 'Delivery accepted successfully.',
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
        
}