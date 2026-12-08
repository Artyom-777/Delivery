<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Restaurant;
use Illuminate\Http\Request;

class RestaurantController extends Controller
{
    public function index()
    {
        $restaurants = Restaurant::latest()->get();

        if($restaurants){
        return view('admin.restaurants.index', compact('restaurants'));
        }
        return redirect()
            ->route('admin.restaurants.index')
            ->with('error', 'No restaurants found!');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
            'description' => 'nullable|string',
            'phone' => 'nullable|string|max:30',
            'address' => 'nullable|string|max:255',
            'opening_time' => 'required|date_format:H:i',
            'closing_time' => 'required|date_format:H:i',
        ]);

        $validated['image'] = $request->file('image')
            ->store('restaurants', 'public');

        Restaurant::create($validated);

        return redirect()
            ->route('admin.restaurants.index')
            ->with('success', 'Restaurant created successfully!');
    }
}