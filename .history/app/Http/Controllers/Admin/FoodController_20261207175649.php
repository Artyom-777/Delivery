<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;

class FoodController extends Controller
{
    public function index(Restaurant $restaurant)
    {
        $restaurant->load('foods.category');

        $categories = \App\Models\Category::where('is_active', true)->get();

        return view('admin.restaurants.foods', compact(
            'restaurant',
            'categories'
        ));
    }
}