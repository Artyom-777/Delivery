<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Cart;
use App\Models\Order;
use App\Services\DeliveryDistanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use App\Services\CheckoutService;
use App\Http\Requests\Customer\StoreAddressRequest;
use App\Services\MultiStopRouteService;
use Illuminate\Support\Facades\Log;

class OrderController extends Controller
{
    
public function store(
    StoreAddressRequest $request,
    DeliveryDistanceService $distanceService,
    MultiStopRouteService $multiStopRouteService,
    CheckoutService $checkoutService
) {
    $validated = $request->validated();

    $cart = Cart::with('items.food.restaurant')
        ->where('user_id', auth()->id())
        ->first();

    if (!$cart || $cart->items->isEmpty()) {
        return back()->with('error', 'Your cart is empty.');
    }

    $items = $cart->items;

    $foods = $items->map(fn ($item) => $item->food);

    if ($foods->contains(null)) {
        throw ValidationException::withMessages([
            'cart' => 'Some products in your cart are unavailable.',
        ]);
    }

    // Get all unique restaurants.
    $restaurants = $foods
        ->map(fn ($food) => $food->restaurant)
        ->unique('id')
        ->values();

    if ($restaurants->contains(null)) {
        throw ValidationException::withMessages([
            'cart' => 'Some restaurants are unavailable.',
        ]);
    }

    // Validate every restaurant.
    foreach ($restaurants as $restaurant) {
        if (!$restaurant->is_active) {
            throw ValidationException::withMessages([
                'cart' => "{$restaurant->name} is currently unavailable.",
            ]);
        }

        if (
            $restaurant->latitude === null ||
            $restaurant->longitude === null
        ) {
            throw ValidationException::withMessages([
                'cart' => "Delivery coordinates are missing for {$restaurant->name}.",
            ]);
        }
    }

    // Validate every food.
    foreach ($foods as $food) {
        if (!$food->is_available) {
            throw ValidationException::withMessages([
                'cart' => "{$food->name} is currently unavailable.",
            ]);
        }
    }

    // Calculate subtotal.
    $subtotal = 0;

    foreach ($items as $item) {
        $price = $item->food->discount_price
            ?? $item->food->price;

        $subtotal += (float) $price * $item->quantity;
    }

    // Use the first cart restaurant as Checkout's
    // initial route point.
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
            (int) $initialRestaurant->id
        );

        $deliveryFee = $distanceService->calculateDeliveryFee(
            $routePlan['billable_distance_meters']
        );

    } catch (\RuntimeException $exception) {
        Log::error('Multi-stop checkout route calculation failed.', [
            'user_id' => auth()->id(),
            'error' => $exception->getMessage(),
        ]);

        return back()->with(
            'error',
            'Unable to calculate delivery route. Please try again.'
        );
    }

    $order = DB::transaction(function () use (
        $validated,
        $items,
        $subtotal,
        $deliveryFee,
        $checkoutService
    ) {
        $order = $checkoutService->createAddressAndOrder(
            $validated,
            $subtotal,
            $deliveryFee
        );

        foreach ($items as $item) {
            $food = $item->food;

            $price = $food->discount_price
                ?? $food->price;

            $order->items()->create([
                'food_id' => $food->id,
                'food_name' => $food->name,
                'price' => $price,
                'quantity' => $item->quantity,
                'total' => $price * $item->quantity,
            ]);
        }

        return $order;
    });

    if ($request->expectsJson()) {
        return response()->json([
            'success' => true,
            'order_id' => $order->id,
            'total' => $order->total,
        ]);
    }

    return redirect()
        ->route('customer.checkout')
        ->with(
            'success',
            "Order #{$order->id} was created successfully. Delivery fee: {$deliveryFee} AMD."
        );
}

}
