@extends('layouts.app')

@section('title', 'Track Your Order')
@section('page', 'customerOrderTracking')

@section('content')

@php
    $restaurant = $order->items->first()?->food?->restaurant;
@endphp

<div class="order-tracking-page"
    id="order-tracking"
    data-location-url="{{ route('orders.tracking.location', $order) }}"
    data-customer-latitude="{{ $order->address?->latitude ?? '' }}"
    data-customer-longitude="{{ $order->address?->longitude ?? '' }}"
    data-restaurant-latitude="{{ $restaurant?->latitude ?? '' }}"
    data-restaurant-longitude="{{ $restaurant?->longitude ?? '' }}">

    <div class="tracking-header">
        <h1>Track Your Order</h1>
        <p>Order #{{ $order->id }}</p>
    </div>

    <div class="tracking-status">
        <h3>Order Status</h3>
        <p id="order-status">
            {{ ucfirst(str_replace('_', ' ', $order->status)) }}
        </p>
        <p id="delivery-status">
            {{ ucfirst(str_replace('_', ' ', $order->delivery?->status ?? 'pending')) }}
        </p>
    </div>

    <div class="tracking-map">
        <div id="courier-tracking-map"></div>
    </div>

    <div class="courier-info" id="courier-info">
        @if($order->delivery?->courier)
            <h3>Your Courier</h3>
            <p id="courier-name">
                {{ $order->delivery->courier->name }}
            </p>
            <p id="courier-message">Waiting for courier location...</p>
        @else
            <p id="courier-message">
                We are finding a courier for your order.
            </p>
        @endif

        <button
            type="button"
            id="confirm-order-btn"
            data-url="{{ route('orders.confirm-received', $order) }}"
            data-csrf-token="{{ csrf_token() }}"
            style="display: none;"
        >
            Ստացել եմ պատվերը
        </button>

        <p id="order-completed-message" style="display: none;">
            Պատվերը հաջողությամբ ավարտված է։
        </p>

    </div>

</div>
@endsection

