<?php

namespace App\Services;

use App\Models\Address;
use App\Models\Order;
use Illuminate\Support\Facades\DB;

class CheckoutService
{
    public function createAddressAndOrder(
        array $validated,
        float $subtotal,
        float $deliveryFee
    ): Order {
        return DB::transaction(function () use (
            $validated,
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

            return Order::create([
                'user_id' => auth()->id(),
                'address_id' => $address->id,
                'subtotal' => $subtotal,
                'delivery_fee' => $deliveryFee,
                'total' => $subtotal + $deliveryFee,
                'status' => 'pending',
                'delivery_notes' => $validated['delivery_notes'] ?? null,
            ]);
        });
    }
}
