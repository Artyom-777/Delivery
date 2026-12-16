<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    /**
     * Display all orders.
     */
    public function index(Request $request)
    {
        $query = Order::with([
            'user',
            'items.food.restaurant',
        ])->latest();

        // Search by order ID, customer name or email.
        if ($request->filled('search')) {
            $search = $request->search;

            $query->where(function ($q) use ($search) {
                $q->where('id', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($userQuery) use ($search) {
                        $userQuery->where('name', 'like', "%{$search}%")
                            ->orWhere('email', 'like', "%{$search}%");
                    });
            });
        }

        // Filter by order status.
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $orders = $query->paginate(15)->withQueryString();

        // Statistics.
        $pendingOrdersCount = Order::where('status', 'pending')->count();

        $processingOrdersCount = Order::whereIn('status', [
            'preparing',
            'ready',
            'assigned',
        ])->count();

        $completedOrdersCount = Order::where('status', 'delivered')->count();

        return view('admin.orders.index', compact(
            'orders',
            'pendingOrdersCount',
            'processingOrdersCount',
            'completedOrdersCount'
        ));
    }

    /**
     * Display a specific order.
     */
    public function show(Order $order)
    {
        $order->load([
            'user',
            'items.food.restaurant',
            'delivery.courier',
            'delivery.stops.restaurant',
        ]);

        return view('admin.orders.show', compact('order'));
    }
}
