@extends('layouts.app')

@section('title', 'Orders')

@section('content')
<div class="admin-orders-page">

    {{-- Page Header --}}
    <div class="orders-header">
        <div>
            <h1>Orders</h1>
            <p>Manage and monitor all customer orders.</p>
        </div>

        <div class="orders-header-actions">
            <span class="orders-date">
                <i class="fa-regular fa-calendar"></i>
                {{ now()->format('M d, Y') }}
            </span>
        </div>
    </div>

    {{-- Statistics --}}
    <div class="orders-stats">

        <div class="order-stat-card">
            <div class="stat-icon total">
                <i class="fa-solid fa-receipt"></i>
            </div>
            <div class="stat-info">
                <span>Total Orders</span>
                <h3>{{ $orders->total() }}</h3>
            </div>
        </div>

        <div class="order-stat-card">
            <div class="stat-icon pending">
                <i class="fa-regular fa-clock"></i>
            </div>
            <div class="stat-info">
                <span>Pending</span>
                <h3>{{ $pendingOrdersCount ?? 0 }}</h3>
            </div>
        </div>

        <div class="order-stat-card">
            <div class="stat-icon processing">
                <i class="fa-solid fa-truck-fast"></i>
            </div>
            <div class="stat-info">
                <span>Processing</span>
                <h3>{{ $processingOrdersCount ?? 0 }}</h3>
            </div>
        </div>

        <div class="order-stat-card">
            <div class="stat-icon completed">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <div class="stat-info">
                <span>Completed</span>
                <h3>{{ $completedOrdersCount ?? 0 }}</h3>
            </div>
        </div>

    </div>

    {{-- Orders Content --}}
    <div class="orders-content">

        <div class="orders-content-header">
            <div>
                <h2>All Orders</h2>
                <p>View and manage customer orders.</p>
            </div>
        </div>

        {{-- Filters --}}
        <form action="{{ route('admin.orders.index') }}"
              method="GET"
              class="orders-filters">

            <div class="orders-search">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input
                    type="text"
                    name="search"
                    placeholder="Search by order ID or customer..."
                    value="{{ request('search') }}"
                >
            </div>

            <select name="status">
                <option value="">All Statuses</option>
                <option value="pending" @selected(request('status') === 'pending')>
                    Pending
                </option>
                <option value="preparing" @selected(request('status') === 'preparing')>
                    Preparing
                </option>
                <option value="ready" @selected(request('status') === 'ready')>
                    Ready
                </option>
                <option value="assigned" @selected(request('status') === 'assigned')>
                    Assigned
                </option>
                <option value="delivered" @selected(request('status') === 'delivered')>
                    Delivered
                </option>
                <option value="cancelled" @selected(request('status') === 'cancelled')>
                    Cancelled
                </option>
            </select>

            <button type="submit" class="filter-btn">
                <i class="fa-solid fa-filter"></i>
                Filter
            </button>

            <a href="{{ route('admin.orders.index') }}"
               class="reset-filter-btn">
                Reset
            </a>

        </form>

        {{-- Orders Table --}}
        <div class="orders-table-wrapper">
            <table class="orders-table">

                <thead>
                    <tr>
                        <th>Order ID</th>
                        <th>Customer</th>
                        <th>Restaurants</th>
                        <th>Date</th>
                        <th>Total</th>
                        <th>Payment</th>
                        <th>Status</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody>
                    @forelse($orders as $order)
                        <tr>
                            <td>
                                <span class="order-id">
                                    #{{ $order->id }}
                                </span>
                            </td>

                            <td>
                                <div class="customer-info">
                                    <div class="customer-avatar">
                                        {{ strtoupper(substr($order->user->name ?? 'U', 0, 1)) }}
                                    </div>
                                    <div>
                                        <strong>
                                            {{ $order->user->name ?? 'Unknown' }}
                                        </strong>
                                        <span>
                                            {{ $order->user->email ?? '' }}
                                        </span>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <span class="restaurant-count">
                                    {{ $order->items
                                        ->map(fn($item) => $item->food?->restaurant_id)
                                        ->filter()
                                        ->unique()
                                        ->count() }}
                                    Restaurants
                                </span>
                            </td>

                            <td>
                                <span class="order-date">
                                    {{ $order->created_at->format('M d, Y') }}
                                </span>
                                <small>
                                    {{ $order->created_at->format('h:i A') }}
                                </small>
                            </td>

                            <td>
                                <strong class="order-total">
                                    {{ number_format($order->total, 0) }} AMD
                                </strong>
                            </td>

                            <td>
                                <span class="payment-status
                                    {{ $order->payment_status ?? 'unpaid' }}">
                                    {{ ucfirst(str_replace('_', ' ', $order->payment_status ?? 'unpaid')) }}
                                </span>
                            </td>

                            <td>
                                <span class="order-status {{ $order->status }}">
                                    <span class="status-dot"></span>
                                    {{ ucfirst(str_replace('_', ' ', $order->status)) }}
                                </span>
                            </td>

                            <td>
                                <a href="{{ route('admin.orders.show', $order) }}"
                                   class="view-order-btn"
                                   title="View order">
                                    <i class="fa-regular fa-eye"></i>
                                </a>
                            </td>
                        </tr>

                    @empty
                        <tr>
                            <td colspan="8">
                                <div class="empty-orders">
                                    <i class="fa-solid fa-receipt"></i>
                                    <h3>No orders found</h3>
                                    <p>There are no orders matching your search.</p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>

            </table>
        </div>

        {{-- Pagination --}}
        @if($orders->hasPages())
            <div class="orders-pagination">
                {{ $orders->withQueryString()->links() }}
            </div>
        @endif

    </div>

</div>
@endsection
