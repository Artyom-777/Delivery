@extends('admin.layouts.app')

@section('title', 'Dashboard')

@section('content')

<div class="dashboard">

    <div class="dashboard-heading">
        <h1>Dashboard</h1>
        <p>Overview of your delivery platform.</p>
    </div>

    {{-- Statistics --}}
    <div class="stats-grid">

        <div class="stat-card">
            <div class="stat-icon purple">
                <i class="fa-solid fa-utensils"></i>
            </div>
            <div>
                <p>Total Restaurants</p>
                <h2>{{ number_format($totalRestaurants) }}</h2>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon yellow">
                <i class="fa-solid fa-bag-shopping"></i>
            </div>
            <div>
                <p>Total Orders</p>
                <h2>{{ number_format($totalOrders) }}</h2>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon blue">
                <i class="fa-solid fa-users"></i>
            </div>
            <div>
                <p>Total Customers</p>
                <h2>{{ number_format($totalCustomers) }}</h2>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon pink">
                <i class="fa-solid fa-motorcycle"></i>
            </div>
            <div>
                <p>Total Couriers</p>
                <h2>{{ number_format($totalCouriers) }}</h2>
            </div>
        </div>

    </div>

    {{-- Dashboard bottom section --}}
    <div class="dashboard-grid">

        {{-- Orders Chart --}}
        <section class="dashboard-panel orders-chart">

            <div class="panel-heading">
                <div>
                    <h2>Orders Overview</h2>
                    <p>Orders created during the last 7 days.</p>
                </div>
                <span class="chart-period">Last 7 Days</span>
            </div>

            @php
                $maxOrders = max($ordersChart->max('total'), 1);
            @endphp

            <div class="chart-placeholder">

                <div class="chart-bars">

                    @foreach($ordersChart as $day)
                        @php
                            $height = $day['total'] > 0
                                ? max(($day['total'] / $maxOrders) * 100, 5)
                                : 0;
                        @endphp

                        <div class="chart-bar">
                            <div
                                style="height: {{ $height }}%;"
                                title="{{ $day['total'] }} orders"
                            ></div>

                            <span class="bar-value">
                                {{ $day['total'] }}
                            </span>
                        </div>
                    @endforeach

                </div>

                <div class="chart-labels">
                    @foreach($ordersChart as $day)
                        <span>{{ $day['label'] }}</span>
                    @endforeach
                </div>

            </div>
        </section>

        {{-- Recent Orders --}}
        <section class="dashboard-panel recent-orders">

            <div class="panel-heading">
                <div>
                    <h2>Recent Orders</h2>
                    <p>Latest customer orders.</p>
                </div>

                <a href="{{ route('admin.orders.index') }}">
                    View All <i class="fa-solid fa-arrow-right"></i>
                </a>
            </div>

            <div class="recent-orders-list">

                @forelse($recentOrders as $order)

                    @php
                        $restaurants = $order->items
                            ->map(fn($item) => $item->food?->restaurant?->name)
                            ->filter()
                            ->unique()
                            ->values();

                        $itemsSummary = $order->items
                            ->map(fn($item) =>
                                ($item->quantity ?? 1) . ' × ' .
                                ($item->food?->name ?? 'Unknown item')
                            )
                            ->take(2)
                            ->implode(', ');

                        $status = strtolower($order->status);
                    @endphp

                    <div class="order-row">

                        <div class="order-info">
                            <strong>#{{ $order->id }}</strong>

                            <span>
                                {{ $order->user?->name ?? 'Unknown customer' }}
                            </span>

                            <small>
                                {{ $restaurants->isNotEmpty()
                                    ? $restaurants->implode(', ')
                                    : 'No restaurant' }}
                            </small>

                            <small>
                                {{ $itemsSummary }}
                                @if($order->items->count() > 2)
                                    +{{ $order->items->count() - 2 }} more
                                @endif
                            </small>
                        </div>

                        <strong class="order-amount">
                            {{ number_format($order->total, 0) }} AMD
                        </strong>

                        <span class="order-status {{ $status }}">
                            {{ ucfirst(str_replace('_', ' ', $status)) }}
                        </span>

                    </div>

                @empty

                    <div class="recent-orders-empty">
                        <i class="fa-solid fa-receipt"></i>
                        <p>No orders yet.</p>
                    </div>

                @endforelse

            </div>

        </section>

    </div>

</div>

@endsection
