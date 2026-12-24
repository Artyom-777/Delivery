@extends('layouts.app')

@section('title', 'Live Order Tracking')
@section('page', 'customerOrderTracking')

@section('content')

@php
    $restaurant = $order->items->first()?->food?->restaurant;
    $delivery = $order->delivery;
    $courier = $delivery?->courier;
    $isDelivered = $delivery?->status === 'delivered';
@endphp

<div
    class="order-tracking-page"
    id="order-tracking"
    data-location-url="{{ route('orders.tracking.location', $order) }}"
    data-cart-url="{{ route('cart.index') }}"
    data-customer-latitude="{{ $order->address?->latitude ?? '' }}"
    data-customer-longitude="{{ $order->address?->longitude ?? '' }}"
    data-restaurants="{{ json_encode(
        $restaurants,
        JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP
    ) }}"
    data-order-status="{{ $order->status }}"
    data-delivery-status="{{ $delivery?->status ?? 'pending' }}"
>

    <main class="tracking-container">

        {{-- Page heading --}}
        <section class="tracking-heading">
            <div>
                <span class="section-eyebrow">YOUR DELIVERY</span>
                <h1>Your order is on its way<span>.</span></h1>
                <p>
                    Follow your courier and see every step of your delivery.
                </p>
            </div>

            <div class="order-number">
                <span>ORDER NUMBER</span>
                <strong>#{{ $order->id }}</strong>
            </div>
        </section>

        {{-- Main live statistics --}}
        <section class="tracking-stats">

            <article class="stat-card">
                <div class="stat-icon stat-icon-time">◷</div>
                <div>
                    <span class="stat-label">ESTIMATED TIME LEFT</span>
                    <strong id="remaining-time">-- min</strong>
                    <small>Approximate arrival</small>
                </div>
            </article>

            <article class="stat-card">
                <div class="stat-icon stat-icon-distance">⌁</div>
                <div>
                    <span class="stat-label">DISTANCE LEFT</span>
                    <strong id="remaining-distance">-- km</strong>
                    <small>Estimated road distance</small>
                </div>
            </article>

            <article class="stat-card">
                <div class="stat-icon stat-icon-status">✓</div>
                <div>
                    <span class="stat-label">DELIVERY STATUS</span>
                    <strong id="delivery-status">
                        {{ ucfirst(str_replace('_', ' ', $delivery?->status ?? 'pending')) }}
                    </strong>
                    <small id="delivery-status-description">
                        We are preparing your delivery.
                    </small>
                </div>
            </article>

        </section>

        {{-- Delivery progress --}}
        <section class="tracking-panel progress-panel">
            <div class="panel-heading">
                <div>
                    <span class="section-eyebrow">DELIVERY JOURNEY</span>
                    <h2>Track every step</h2>
                </div>

                <span class="progress-percentage" id="progress-percentage">
                    0%
                </span>
            </div>

            <div class="progress-track">
                <div
                    class="progress-fill"
                    id="delivery-progress-fill"
                    style="width: 0%"
                ></div>
            </div>

            <div class="delivery-timeline">

                <div class="timeline-step" data-stage="assigned">
                    <div class="timeline-icon">✓</div>
                    <div>
                        <strong>Courier assigned</strong>
                        <small>Your courier is ready.</small>
                    </div>
                </div>

                <div class="timeline-step" data-stage="to_restaurant">
                    <div class="timeline-icon">🏪</div>
                    <div>
                        <strong>Going to restaurant</strong>
                        <small>Courier is heading to pick up your order.</small>
                    </div>
                </div>

                <div class="timeline-step" data-stage="waiting_at_restaurant">
                    <div class="timeline-icon">🍔</div>
                    <div>
                        <strong>At the restaurant</strong>
                        <small>Your order is being picked up.</small>
                    </div>
                </div>

                <div class="timeline-step" data-stage="to_customer">
                    <div class="timeline-icon">🛵</div>
                    <div>
                        <strong>On the way to you</strong>
                        <small>Your courier is bringing your order.</small>
                    </div>
                </div>

                <div class="timeline-step" data-stage="arrived">
                    <div class="timeline-icon">📍</div>
                    <div>
                        <strong>Arrived at your location</strong>
                        <small>Your order is ready to be received.</small>
                    </div>
                </div>

            </div>
        </section>

        {{-- Map and courier information --}}
        <section class="tracking-main-grid">

            <div class="tracking-panel map-panel">
                <div class="panel-heading map-heading">
                    <div>
                        <span class="section-eyebrow">LIVE LOCATION</span>
                        <h2>Courier on the map</h2>
                    </div>

                    <span class="map-live-label">
                        <span class="live-dot"></span>
                        Updating live
                    </span>
                </div>

                <div class="tracking-map">
                    <div id="courier-tracking-map"></div>
                </div>

                <div class="map-legend">
                    <span><i class="legend-courier"></i> Courier</span>
                    <span><i class="legend-restaurant"></i> Restaurant</span>
                    <span><i class="legend-customer"></i> Your location</span>
                </div>
            </div>

            <aside class="tracking-side">

                {{-- Courier card --}}
                <div class="tracking-panel courier-card">
                    <span class="section-eyebrow">YOUR COURIER</span>

                    <div class="courier-profile">
                        <div class="courier-avatar">🛵</div>

                        <div class="courier-details">
                            <h3 id="courier-name">
                                {{ $courier?->name ?? 'Finding courier...' }}
                            </h3>

                            <span id="courier-availability">
                                {{ $courier ? 'Your delivery partner' : 'Please wait' }}
                            </span>
                        </div>

                        <span class="courier-online-dot"></span>
                    </div>

                    <div class="courier-message" id="courier-message">
                        @if($isDelivered)
                            Your order has been delivered.
                        @else
                            Waiting for courier location...
                        @endif
                    </div>

                    <div class="courier-route-info">
                        <div>
                            <span>FROM</span>
                            <strong>{{ $restaurant?->name ?? 'Restaurant' }}</strong>
                        </div>

                        <div class="route-divider"></div>

                        <div>
                            <span>DELIVERING TO</span>
                            <strong>{{ $order->address?->full_address ?? 'Your address' }}</strong>
                        </div>
                    </div>
                </div>

                {{-- Order information --}}
                <div class="tracking-panel order-details-card">
                    <span class="section-eyebrow">ORDER DETAILS</span>
                    <h3>Order summary</h3>

                    <div class="order-items">
                        @foreach($order->items as $item)
                            <div class="order-item">
                                <span>
                                    {{ $item->quantity }} × {{ $item->food_name }}
                                </span>

                                <strong>
                                    {{ number_format($item->total, 0) }} AMD
                                </strong>
                            </div>
                        @endforeach
                    </div>

                    <div class="order-total-row">
                        <span>Subtotal</span>
                        <strong>{{ number_format($order->subtotal, 0) }} AMD</strong>
                    </div>

                    <div class="order-total-row">
                        <span>Delivery fee</span>
                        <strong>{{ number_format($order->delivery_fee, 0) }} AMD</strong>
                    </div>

                    <div class="order-total">
                        <span>Total paid</span>
                        <strong>{{ number_format($order->total, 0) }} AMD</strong>
                    </div>
                </div>

            </aside>
        </section>

        {{-- Customer confirmation --}}
        <section
            class="tracking-panel confirmation-panel"
            id="confirmation-panel"
            @if($isDelivered) style="display: none;" @endif
        >
            <div class="confirmation-icon">📦</div>

            <div class="confirmation-content">
                <h2>Have you received your order?</h2>
                <p>
                    Once your courier arrives and hands over your order,
                    please confirm its receipt.
                </p>
            </div>

            <button
                type="button"
                id="confirm-order-btn"
                data-url="{{ route('orders.confirm-received', $order) }}"
                data-dashboard-url="{{ route('home') }}"
                data-csrf-token="{{ csrf_token() }}"
                style="display: none;"
            >
                <span>✓</span>
                I received my order
            </button>
        </section>

        <div
            class="order-completed-message"
            id="order-completed-message"
            @if(!$isDelivered) style="display: none;" @endif
        >
            <span>✓</span>
            <div>
                <strong>Order successfully completed!</strong>
                <p>Thank you for ordering with FoodExpress.</p>
            </div>
        </div>

    </main>

    <footer class="tracking-footer">
        <p>FoodExpress · Fresh food, delivered with care.</p>
    </footer>

</div>
@endsection
