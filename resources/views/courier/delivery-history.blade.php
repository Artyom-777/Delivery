@extends('layouts.app')

@section('title', 'Delivery History')

@section('page', 'courierDeliveryHistory')

@section('content')
<div class="courier-delivery-history">

    <div class="page-header">
        <h1>Delivery History</h1>
        <p>View all your completed deliveries.</p>
    </div>

    @if($deliveries->count())

        <div class="history-list">

            @foreach($deliveries as $delivery)

                <div class="history-card">

                    <div class="history-card-header">
                        <h3>Delivery #{{ $delivery->id }}</h3>
                        <span class="delivery-status">
                            {{ ucfirst($delivery->status) }}
                        </span>
                    </div>

                    <div class="history-card-info">
                        <p>
                            <strong>Order ID:</strong>
                            #{{ $delivery->order_id }}
                        </p>

                        <p>
                            <strong>Completed:</strong>
                            {{ $delivery->delivered_at?->format('d.m.Y H:i') ?? 'N/A' }}
                        </p>
                    </div>

                </div>

            @endforeach

        </div>

        <div class="history-pagination">
            {{ $deliveries->links() }}
        </div>

    @else

        <div class="empty-history">
            <i class="fa-solid fa-clock-rotate-left"></i>
            <h2>No Delivery History</h2>
            <p>You haven't completed any deliveries yet.</p>
        </div>

    @endif

</div>
@endsection
