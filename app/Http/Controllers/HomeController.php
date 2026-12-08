<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Restaurant;
use App\Models\Food;

class HomeController extends Controller
{
    public function index()
    {
        $categories = Category::where('is_active', true)->latest()->get();

        $restaurants = Restaurant::where('is_active', true)
            ->latest()
            ->get();

        $specialFoods = Food::with('restaurant')
            ->where('is_available', true)
            ->whereNotNull('discount_price')
            ->latest()
            ->take(8)
            ->get();

        return view('home', compact(
            'categories',
            'restaurants',
            'specialFoods'
        ));
    }
}