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

class OrderController extends Controller
{
    public function store(
        Request $request,
        DeliveryDistanceService $distanceService
    ) {
        $validated = $request->validate([
            'phone' => ['required', 'string', 'max:30'],
            'full_address' => ['required', 'string', 'max:1000'],
            'apartment' => ['nullable', 'string', 'max:50'],
            'entrance' => ['nullable', 'string', 'max:50'],
            'floor' => ['nullable', 'string', 'max:50'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'delivery_notes' => ['nullable', 'string', 'max:1000'],
        ]);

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

        $restaurantIds = $foods
            ->pluck('restaurant_id')
            ->unique();

        if ($restaurantIds->count() !== 1) {
            throw ValidationException::withMessages([
                'cart' => 'You can order from only one restaurant at a time.',
            ]);
        }

        $restaurant = $foods->first()->restaurant;

        if (!$restaurant || !$restaurant->is_active) {
            throw ValidationException::withMessages([
                'cart' => 'This restaurant is currently unavailable.',
            ]);
        }

        foreach ($foods as $food) {
            if (!$food->is_available) {
                throw ValidationException::withMessages([
                    'cart' => "{$food->name} is currently unavailable.",
                ]);
            }
        }

        if (
            $restaurant->latitude === null ||
            $restaurant->longitude === null
        ) {
            throw ValidationException::withMessages([
                'cart' => 'Restaurant delivery coordinates are missing.',
            ]);
        }

        $subtotal = 0;

        foreach ($items as $item) {
            $price = $item->food->discount_price
                ?? $item->food->price;

            $subtotal += (float) $price * $item->quantity;
        }

        try {
            $distance = $distanceService->getDistanceInMeters(
                (float) $restaurant->latitude,
                (float) $restaurant->longitude,
                (float) $validated['latitude'],
                (float) $validated['longitude']
            );

            $deliveryFee = $distanceService
                ->calculateDeliveryFee($distance);

        } catch (RuntimeException $exception) {
            return back()->with(
                'error',
                'Unable to calculate delivery fee. Please try again.'
            );
        }

        $order = DB::transaction(function () use (
            $validated,
            $items,
            $subtotal,
            $deliveryFee
        ) {
            $address = Address::create([
                'user_id' => auth()->id(),
                'title' => 'Checkout address',
                'full_address' => $validated['full_address'],
                'apartment' => $validated['apartment'] ?? null,
                'entrance' => $validated['entrance'] ?? null,
                'floor' => $validated['floor'] ?? null,
                'phone' => $validated['phone'],
                'latitude' => $validated['latitude'],
                'longitude' => $validated['longitude'],
                'is_default' => false,
            ]);

            $order = Order::create([
                'user_id' => auth()->id(),
                'address_id' => $address->id,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'total' => $subtotal + $deliveryFee,
                'status' => 'pending',
                'delivery_notes' => $validated['delivery_notes'] ?? null,
            ]);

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
