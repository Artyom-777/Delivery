<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Cart;
use Illuminate\Http\Request;
use App\Services\DeliveryDistanceService;
use Illuminate\Validation\ValidationException;
use RuntimeException;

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

        if ($foods->contains(null) || $foods->pluck('restaurant_id')->unique()->count() !== 1) {
            return response()->json([
                'message' => 'Your cart must contain products from one restaurant.',
            ], 422);
        }

        $restaurant = $foods->first()->restaurant;

        if (
            !$restaurant ||
            !$restaurant->is_active ||
            $foods->contains(fn ($food) => !$food->is_available)
        ) {
            return response()->json([
                'message' => 'Restaurant or some products are unavailable.',
            ], 422);
        }

        if (
            $restaurant->latitude === null ||
            $restaurant->longitude === null
        ) {
            return response()->json([
                'message' => 'Restaurant coordinates are missing.',
            ], 422);
        }

        try {
            $distance = $distanceService->getDistanceInMeters(
                (float) $restaurant->latitude,
                (float) $restaurant->longitude,
                (float) $validated['latitude'],
                (float) $validated['longitude']
            );

            $deliveryFee = $distanceService->calculateDeliveryFee($distance);

        } catch (RuntimeException $exception) {
            return response()->json([
                'message' => 'Unable to calculate delivery fee.',
            ], 503);
        }

        return response()->json([
            'distance_km' => round($distance / 1000, 2),
            'delivery_fee' => $deliveryFee,
        ]);
    }

}