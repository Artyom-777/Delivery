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
