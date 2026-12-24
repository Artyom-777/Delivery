<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Cart;
use Illuminate\Http\Request;
use App\Services\DeliveryDistanceService;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use App\Services\MultiStopRouteService;

class CheckoutController extends Controller
{
    public function index(Request $request)
    {
        $cart = Cart::with([
            'items.food.restaurant'
        ])
        ->where('user_id', auth()->id())
        ->first();

        if (!$cart || $cart->items->isEmpty()) {
            return redirect()->back()->with(
                'error',
                'Your cart is empty.'
            );
        }

        $addresses = Address::where(
            'user_id',
            auth()->id()
        )
        ->orderByDesc('is_default')
        ->get();

        return view('checkout.index', compact(
            'cart',
            'addresses'
        ));
    }
    
    public function calculateDeliveryFee(
        Request $request,
        MultiStopRouteService $multiStopRouteService,
        DeliveryDistanceService $distanceService
    ) {
        $validated = $request->validate([
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
        ]);

        $cart = Cart::with('items.food.restaurant')
            ->where('user_id', auth()->id())
            ->first();

        if (!$cart || $cart->items->isEmpty()) {
            return response()->json([
                'message' => 'Your cart is empty.',
            ], 422);
        }

        $foods = $cart->items->map(fn ($item) => $item->food);

        if ($foods->contains(null)) {
            return response()->json([
                'message' => 'Some products are unavailable.',
            ], 422);
        }

        if ($foods->contains(fn ($food) => !$food->is_available)) {
            return response()->json([
                'message' => 'Some products are unavailable.',
            ], 422);
        }

        $restaurants = $foods
            ->map(fn ($food) => $food->restaurant)
            ->filter()
            ->unique('id')
            ->values();

        if ($restaurants->isEmpty()) {
            return response()->json([
                'message' => 'Restaurants not found.',
            ], 422);
        }

        foreach ($restaurants as $restaurant) {
            if (
                !$restaurant->is_active ||
                $restaurant->latitude === null ||
                $restaurant->longitude === null
            ) {
                return response()->json([
                    'message' => 'A restaurant is inactive or its coordinates are missing.',
                ], 422);
            }
    }

    // Checkout-ի սկզբնական ռեստորանը՝ Cart-ի առաջին ուտեստի ռեստորանը։
    $initialRestaurant = $foods->first()->restaurant;

    $restaurantPoints = $restaurants->map(fn ($restaurant) => [
        'id' => $restaurant->id,
        'latitude' => (float) $restaurant->latitude,
        'longitude' => (float) $restaurant->longitude,
    ])->all();

    try {
        $routePlan = $multiStopRouteService->buildRoute(
            $restaurantPoints,
            [
                'latitude' => (float) $initialRestaurant->latitude,
                'longitude' => (float) $initialRestaurant->longitude,
            ],
            [
                'latitude' => (float) $validated['latitude'],
                'longitude' => (float) $validated['longitude'],
            ],
            $initialRestaurant->id
        );

        $distance = $routePlan['billable_distance_meters'];

        $deliveryFee = $distanceService->calculateDeliveryFee($distance);

    } catch (\Throwable $exception) {
        \Illuminate\Support\Facades\Log::error(
            'Multi-restaurant delivery fee calculation failed.',
            ['exception' => $exception->getMessage()]
        );

        return response()->json([
            'message' => 'Unable to calculate delivery fee.',
        ], 503);
    }

    return response()->json([
        'distance_km' => round($distance / 1000, 2),
        'delivery_fee' => $deliveryFee,
        'restaurants' => $routePlan['stops'],
    ]);
}
}