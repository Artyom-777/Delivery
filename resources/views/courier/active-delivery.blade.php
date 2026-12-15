@extends('layouts.app')

@section('title', 'Active Delivery')

@section('page', 'courierActiveDelivery')

@section('content')
<div
    class="courier-active-delivery"
    data-csrf-token="{{ csrf_token() }}"
    data-has-active-delivery="{{ $activeDelivery ? 'true' : 'false' }}"
    @if($activeDelivery)
        data-delivery-id="{{ $activeDelivery->id }}"
        data-restaurant-arrived-url="{{ route('courier.deliveries.restaurant-arrived', $activeDelivery) }}"
        data-customer-arrived-url="{{ route('courier.deliveries.customer-arrived', $activeDelivery) }}"
        data-progress-url="{{ route('courier.deliveries.progress', $activeDelivery) }}"
    @endif
>

    <div class="page-header">
        <h1>Active Delivery</h1>
        <p>View your currently assigned delivery.</p>
    </div>

    @if($activeDelivery)

        <div class="delivery-card">
            <h2>Delivery #{{ $activeDelivery->id }}</h2>

            <div class="delivery-info">
                <p>
                    <strong>Order ID:</strong>
                    #{{ $activeDelivery->order_id }}
                </p>

                <p>
                    <strong>Status:</strong>
                    {{ ucfirst($activeDelivery->status) }}
                </p>

                <p>
                    <strong>Assigned at:</strong>
                    {{ $activeDelivery->assigned_at?->format('d.m.Y H:i') ?? 'N/A' }}
                </p>
            </div>

            <div class="delivery-progress">
                <h3>Delivery progress</h3>

                <div class="progress-track">
                    <div class="progress-fill" id="delivery-progress-fill"></div>
                </div>

                <div class="progress-labels">
                    <span>Restaurant</span>
                    <span>Customer</span>
                </div>
            </div>

            <div class="delivery-map-section">
                <h3>Courier Live Location</h3>

                <div id="courier-delivery-map"></div>

                <div class="map-legend">
                    <span><i class="legend-dot courier-dot"></i> Courier</span>
                    <span><i class="legend-dot restaurant-dot"></i> Restaurant</span>
                    <span><i class="legend-dot customer-dot"></i> Customer</span>
                </div>
            </div>

            <div class="delivery-action" id="restaurant-arrival-section">
                <div class="action-icon">
                    <i class="fa-solid fa-utensils"></i>
                </div>

                <h3>Arrived at restaurant?</h3>

                <p>
                    Confirm your arrival at the restaurant.
                    A 5-second countdown will start before continuing.
                </p>

                <button
                    type="button"
                    class="delivery-action-btn"
                    id="restaurant-arrived-btn"
                >
                    <i class="fa-solid fa-location-dot"></i>
                    I've arrived at restaurant
                </button>
            </div>

            <div
                class="delivery-countdown"
                id="delivery-countdown"
                hidden
            >
                <i class="fa-solid fa-clock"></i>

                <h3>Preparing to continue</h3>

                <div id="countdown-number">5</div>

                <p>
                    Your journey to the customer will begin shortly.
                </p>
            </div>

            @if($activeDelivery)
                @foreach($activeDelivery->stops as $stop)
                    @if($stop->status === 'arrived')
                        <div class="delivery-action" id="restaurant-pickup-section">

                            <div class="action-icon">
                                <i class="fa-solid fa-box"></i>
                            </div>

                            <h3>Order picked up?</h3>

                            <p>
                                Confirm that you have picked up the order from
                                {{ $stop->restaurant->name }}.
                            </p>

                            <button
                                type="button"
                                class="delivery-action-btn"
                                id="restaurant-pickup-btn"
                                data-url="{{ route(
                                    'courier.deliveries.stops.pickup',
                                    [
                                        'delivery' => $activeDelivery->id,
                                        'stop' => $stop->id
                                    ]
                                ) }}"
                            >
                                <i class="fa-solid fa-check"></i>
                                I've picked up the order
                            </button>

                        </div>
                    @endif
                @endforeach
            @endif

            <div
                class="delivery-action"
                id="customer-arrival-section"
                hidden
            >
                <div class="action-icon">
                    <i class="fa-solid fa-house"></i>
                </div>

                <h3>Arrived at customer?</h3>

                <p>Confirm that you have reached the customer's location.</p>

                <button
                    type="button"
                    class="delivery-action-btn"
                    id="customer-arrived-btn"
                >
                    <i class="fa-solid fa-check"></i>
                    I've arrived at customer
                </button>
            </div>

        </div>

    @else

        <div class="empty-delivery">
            <i class="fa-solid fa-box-open"></i>
            <h2>No Active Delivery</h2>
            <p>You don't have an active delivery at the moment.</p>
        </div>

    @endif

</div>
@endsection
