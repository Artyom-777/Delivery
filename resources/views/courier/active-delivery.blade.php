@extends('layouts.app')

@section('title', 'Active Delivery')

@section('page', 'courierActiveDelivery')

@section('content')
<div
    class="courier-active-delivery"
    data-location-url="{{ route('courier.location.update') }}"
    data-csrf-token="{{ csrf_token() }}"
    data-has-active-delivery="{{ $activeDelivery ? 'true' : 'false' }}"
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
