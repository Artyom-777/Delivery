<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Restaurant;
use App\Models\Food;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    public function index()
    {
        $categories = Category::where('is_active', true)
            ->latest()
            ->get();
    
        $restaurants = Restaurant::where('is_active', true)
            ->latest()
            ->paginate(10);
    
        $specialFoods = Food::with('restaurant')
            ->where('is_available', true)
            ->whereNotNull('discount_price')
            ->latest()
            ->take(8)
            ->get();
    
        $allFoods = Food::with(['restaurant', 'category'])
            ->where('is_available', true)
            ->whereHas('restaurant', function ($query) {
                $query->where('is_active', true);
            })
            ->latest()
            ->paginate(10);
    
        return view('home', compact(
            'categories',
            'restaurants',
            'specialFoods',
            'allFoods'
        ));
    }

    public function loadMoreRestaurants(Request $request)
    {
        $restaurants = Restaurant::where('is_active', true)
            ->latest()
            ->paginate(10);

        return response()->json([
            'data' => $restaurants->items(),
            'next_page_url' => $restaurants->nextPageUrl(),
        ]);
    }
}