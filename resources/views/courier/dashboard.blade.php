@extends('layouts.app')

@section('page', 'courierDashboard')

@section('content')

<div class="courier-dashboard">

    @if(session('success'))
        <div class="alert alert-success">
            {{ session('success') }}
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-error">
            {{ session('error') }}
        </div>
    @endif

    <h1>Courier Dashboard</h1>

    {{-- Availability --}}
    <div class="availability-card">
        <h3>Your Availability</h3>

        @if($profile->is_available)
            <span class="status online">Online</span>
        @else
            <span class="status offline">Offline</span>
        @endif

        <form action="{{ route('courier.availability') }}" method="POST">
            @csrf

            <button type="submit"
                class="availability-btn {{ $profile->is_available ? 'go-offline' : 'go-online' }}">
                {{ $profile->is_available ? 'Go Offline' : 'Go Online' }}
            </button>
        </form>
    </div>

    {{-- Pending Delivery Offer --}}
    @if($pendingOffer)
        <div class="delivery-offer-card"
            id="delivery-offer"
            data-expires-at="{{ $pendingOffer->expires_at->timestamp }}"
            data-accept-url="{{ route('courier.offers.accept', $pendingOffer->id) }}"
            data-reject-url="{{ route('courier.offers.reject', $pendingOffer->id) }}">

            <h3>New Delivery Offer!</h3>

            <div class="offer-info">
                <p>
                    <strong>Delivery ID:</strong>
                    #{{ $pendingOffer->delivery_id }}
                </p>

                <p>
                    <strong>Restaurant:</strong>
                    {{ $pendingOffer->delivery->order->items->first()?->food?->restaurant?->name ?? 'N/A' }}
                </p>
            </div>

            <div class="offer-timer">
                <span id="offer-countdown">30</span>
                <small>seconds remaining</small>
            </div>

            <div class="offer-actions">
                <button type="button" id="accept-offer">
                    Accept
                </button>

                <button type="button" id="reject-offer">
                    Cancel
                </button>
            </div>

            <p id="offer-message"></p>
        </div>
    @endif

    {{-- Statistics --}}
    <div class="courier-stats">

        <div class="stat-card">
            <h4>Completed Deliveries</h4>
            <p>{{ $completedDeliveries }}</p>
        </div>

        <div class="stat-card">
            <h4>Today's Deliveries</h4>
            <p>{{ $todayDeliveries }}</p>
        </div>

    </div>

    {{-- Active Delivery --}}
    <div class="active-delivery-card">

        <h3>Active Delivery</h3>

        @if($activeDelivery)

            <div class="delivery-info">
                <p>
                    <strong>Delivery ID:</strong>
                    #{{ $activeDelivery->id }}
                </p>

                <p>
                    <strong>Status:</strong>
                    {{ ucfirst($activeDelivery->status) }}
                </p>

                <p>
                    <strong>Assigned:</strong>
                    {{ $activeDelivery->assigned_at?->format('d.m.Y H:i') ?? 'N/A' }}
                </p>
            </div>

        @else

            <p class="no-delivery">
                You don't have an active delivery.
            </p>

        @endif

    </div>

</div>

@endsection
