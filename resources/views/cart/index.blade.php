@extends('layouts.app')

@section('title', 'My Cart')
@section('page', 'cart')

@section('content')
    <section class="cart-section">
        <div class="cart-container">

        <div class="cart-heading">
            <div>
                <h1>My Cart</h1>
                <p>Review your selected foods</p>
            </div>

            <a href="{{ route('home') }}" class="back-home-btn">
                <i class="fa-solid fa-arrow-left"></i>
                Back to Home
            </a>
        </div>

            @if(!$cart || $cart->items->isEmpty())
                <div class="empty-cart">
                    <i class="fa-solid fa-cart-shopping"></i>
                    <h2>Your cart is empty</h2>
                    <p>You haven't added any foods yet.</p>

                    <a href="{{ route('home') }}">
                        Browse Foods
                    </a>
                </div>
            @else
                <div class="cart-items">
                    @foreach($cart->items as $item)
                        @if($item->food)
                            @php
                                $food = $item->food;
                                $price = $food->discount_price ?? $food->price;
                            @endphp

                            <div class="cart-item" data-unit-price="{{ $price }}">
                                <div class="cart-item-image">
                                    @if($food->image)
                                        <img
                                            src="{{ asset('storage/' . $food->image) }}"
                                            alt="{{ $food->name }}"
                                        >
                                    @endif
                                </div>

                                <div class="cart-item-info">
                                    <h3>{{ $food->name }}</h3>

                                    <p>
                                        {{ $food->restaurant->name ?? 'Restaurant' }}
                                    </p>

                                    <span>
                                        {{ number_format($price, 2) }} ֏
                                    </span>
                                </div>

                                    <div class="cart-item-quantity">
                                        <form
                                            action="{{ route('cart.update', $item->id) }}"
                                            method="POST"
                                            class="quantity-form"
                                        >
                                            @csrf
                                            @method('PUT')

                                            <div class="quantity-control">
                                                <button type="button" class="quantity-minus">
                                                    <i class="fa-solid fa-minus"></i>
                                                </button>

                                                <input
                                                    type="number"
                                                    name="quantity"
                                                    value="{{ $item->quantity }}"
                                                    min="1"
                                                    max="99"
                                                    readonly
                                                >

                                                <button type="button" class="quantity-plus">
                                                    <i class="fa-solid fa-plus"></i>
                                                </button>
                                            </div>
                                        </form>
                                    </div>

                                    <div class="cart-item-total">
                                        <span class="item-total">
                                            {{ number_format($price * $item->quantity, 2) }} ֏
                                        </span>

                                        <form action="{{ route('cart.remove', $item->id) }}"
                                            method="POST"
                                            onsubmit="return confirm('Remove this food from your cart?')">
                                            @csrf
                                            @method('DELETE')

                                            <button type="submit" class="remove-cart-btn">
                                                <i class="fa-solid fa-trash"></i>
                                                Remove
                                            </button>
                                        </form>
                                    </div>
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif

                                @php
                        $totalQuantity = $cart->items->sum('quantity');

                        $totalPrice = $cart->items->sum(function ($item) {
                            if (!$item->food) {
                                return 0;
                            }

                            $price = $item->food->discount_price ?? $item->food->price;

                            return $price * $item->quantity;
                        });
                    @endphp

                    <div class="cart-summary">
                        <h2>Order Summary</h2>

                        <div class="summary-row">
                            <span>Total Items</span>
                            <strong id="total-items">{{ $totalQuantity }}</strong>
                        </div>

                        <div class="summary-row">
                            <span>Total Price</span>
                            <strong id="total-price">{{ number_format($totalPrice, 2) }} ֏</strong>
                        </div>

                        <a href="{{ route('customer.checkout') }}" class="checkout-btn">
                            Proceed to Checkout
                            <i class="fa-solid fa-arrow-right"></i>
                        </a>
                    </div>

        </div>
    </section>
@endsection