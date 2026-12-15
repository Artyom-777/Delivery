@extends('layouts.app')

@section('title', 'Checkout')

@section('page', 'checkout')

@section('content')

<div class="checkout-page">

    <h1>Checkout</h1>

    <div class="checkout-layout">

        {{-- LEFT COLUMN --}}
        <div class="checkout-main">

            {{-- ORDER SUMMARY --}}
            <div class="checkout-summary">

                <h2>Your Order</h2>

                @foreach($cart->items as $item)
                    @if($item->food)
                        @php
                            $food = $item->food;
                            $price = $food->discount_price ?? $food->price;
                            $itemTotal = $price * $item->quantity;
                        @endphp

                        <div class="checkout-item cart-item"
                             data-food-id="{{ $food->id }}">

                            <div class="checkout-item-info">
                                <h3>{{ $food->name }}</h3>

                                <span class="item-total">
                                    {{ number_format($itemTotal, 2) }} ֏
                                </span>
                            </div>

                            <form
                                action="{{ route('cart.update', $item->id) }}"
                                method="POST"
                                class="quantity-form"
                            >
                                @csrf
                                @method('PUT')

                                <button type="button"
                                        class="quantity-minus">−</button>

                                <input
                                    type="number"
                                    name="quantity"
                                    value="{{ $item->quantity }}"
                                    min="1"
                                    max="99"
                                    readonly
                                >

                                <button type="button"
                                        class="quantity-plus">+</button>
                            </form>

                        </div>
                    @endif
                @endforeach

                {{-- ORDER TOTALS --}}
                <div class="checkout-totals">

                    <p>
                        Items:
                        <strong id="total-items">
                            {{ $cart->items->sum('quantity') }}
                        </strong>
                    </p>

                    <p>
                        Subtotal:
                        <strong id="total-price">
                            {{ number_format($cart->items->sum(fn($item) => $item->food ? ($item->food->discount_price ?? $item->food->price) * $item->quantity : 0), 2) }} ֏
                        </strong>
                    </p>

                    <p>
                        Delivery distance:
                        <strong id="delivery-distance">—</strong>
                    </p>

                    <p>
                        Delivery fee:
                        <strong id="delivery-fee">—</strong>
                    </p>

                    <p>
                        Total:
                        <strong id="checkout-total">—</strong>
                    </p>

                </div>

            </div>

            {{-- DELIVERY ADDRESS --}}
            <div class="checkout-delivery">

                <h2>Delivery Address</h2>

                <form
                    action="{{ route('customer.orders.store') }}"
                    method="POST"
                    id="checkout-form"
                >

                    @csrf

                    <label for="phone">Phone number</label>

                    <input
                        type="tel"
                        name="phone"
                        id="phone"
                        value="{{ old('phone') }}"
                        required
                    >

                    @php
                        $restaurants = $cart->items
                            ->map(fn ($item) => $item->food?->restaurant)
                            ->filter()
                            ->unique('id')
                            ->values()
                            ->map(fn ($restaurant) => [
                                'id' => $restaurant->id,
                                'name' => $restaurant->name,
                                'latitude' => (float) $restaurant->latitude,
                                'longitude' => (float) $restaurant->longitude,
                            ]);
                    @endphp

                    <h3>Select delivery location</h3>

                    <div
                        id="checkout-map"
                        data-restaurants='@json($restaurants)'
                    ></div>

                    <label for="full_address">Delivery address</label>

                    <input
                        type="text"
                        name="full_address"
                        id="full_address"
                        value="{{ old('full_address') }}"
                        required
                        readonly
                        placeholder="Select a location on the map"
                    >

                    <div class="checkout-address-grid">

                        <div>
                            <label for="apartment">Apartment</label>
                            <input
                                type="text"
                                name="apartment"
                                id="apartment"
                                value="{{ old('apartment') }}"
                            >
                        </div>

                        <div>
                            <label for="entrance">Entrance</label>
                            <input
                                type="text"
                                name="entrance"
                                id="entrance"
                                value="{{ old('entrance') }}"
                            >
                        </div>

                        <div>
                            <label for="floor">Floor</label>
                            <input
                                type="text"
                                name="floor"
                                id="floor"
                                value="{{ old('floor') }}"
                            >
                        </div>

                    </div>

                    <label for="delivery_notes">Delivery notes</label>

                    <textarea
                        name="delivery_notes"
                        id="delivery_notes"
                    >{{ old('delivery_notes') }}</textarea>

                    <input
                        type="hidden"
                        name="latitude"
                        id="latitude"
                    >

                    <input
                        type="hidden"
                        name="longitude"
                        id="longitude"
                    >

                </form>

            </div>

        </div>

        {{-- RIGHT COLUMN --}}
        <aside class="checkout-payment">

            <h2>Payment</h2>

            <p class="payment-description">
                Complete your delivery details and review your order
                before continuing to payment.
            </p>

            <div class="payment-method">
                <div class="payment-method-icon">💳</div>

                <div>
                    <h3>Credit / Debit Card</h3>
                    <p>Secure card payment with Stripe</p>
                </div>
            </div>

            {{-- Stripe Payment Element will be mounted here --}}
            <div
                id="payment-element"
                data-stripe-key="{{ config('services.stripe.key') }}"
                data-payment-intent-url="{{ route('customer.orders.payment-intent', ['order' => '__ORDER_ID__']) }}"
            ></div>

            <div class="payment-total">
                <span>Amount to pay</span>

                <strong id="payment-total">—</strong>
            </div>

            <button
                type="submit"
                form="checkout-form"
                class="checkout-submit"
            >
                Continue to payment
            </button>

            <p class="payment-security">
                <span>🔒</span>
                Secure payment processing
            </p>

        </aside>

    </div>

</div>

@endsection
