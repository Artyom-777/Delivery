<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\Restaurant;
use App\Models\User;
use App\Models\CourierProfile;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // General statistics
        $totalRestaurants = Restaurant::count();

        $totalOrders = Order::count();

        $totalCustomers = User::where('role', 'customer')->count();

        $totalCouriers = CourierProfile::count();

        // Recent orders
        $recentOrders = Order::with([
            'user',
            'items.food.restaurant',
        ])
            ->latest()
            ->take(5)
            ->get();

        // Orders chart: last 7 days
        $startDate = Carbon::today()->subDays(6);
        $endDate = Carbon::today();

        $ordersByDate = Order::query()
            ->selectRaw('DATE(created_at) as order_date, COUNT(*) as total')
            ->whereBetween('created_at', [
                $startDate->copy()->startOfDay(),
                $endDate->copy()->endOfDay(),
            ])
            ->groupBy(DB::raw('DATE(created_at)'))
            ->pluck('total', 'order_date');

        $ordersChart = collect();

        for ($i = 0; $i < 7; $i++) {
            $date = $startDate->copy()->addDays($i);
            $dateKey = $date->format('Y-m-d');

            $ordersChart->push([
                'label' => $date->format('D'),
                'date' => $dateKey,
                'total' => (int) ($ordersByDate[$dateKey] ?? 0),
            ]);
        }

        return view('admin.dashboard', compact(
            'totalRestaurants',
            'totalOrders',
            'totalCustomers',
            'totalCouriers',
            'recentOrders',
            'ordersChart'
        ));
    }
}