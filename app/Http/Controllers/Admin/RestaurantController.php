<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRestaurantRequest;
use App\Models\Restaurant;
use Illuminate\Support\Facades\Storage;

class RestaurantController extends Controller
{
    public function index()
    {
        $restaurants = Restaurant::latest()->get();

        return view('admin.restaurants.index', compact('restaurants'));
    }

    public function store(StoreRestaurantRequest $request)
    {
        $validated = $request->validated();
    
        $validated['image'] = $request->file('image')
            ->store('restaurants', 'public');
    
        Restaurant::create($validated);
    
        return redirect()
            ->route('admin.restaurants.index')
            ->with('success', 'Restaurant created successfully!');
    }

    public function destroy(Restaurant $restaurant)
    {
        // Չթույլատրել ջնջել ռեստորանը, եթե ունի Food-եր
        if ($restaurant->foods()->exists()) {
            return redirect()
                ->route('admin.restaurants.index')
                ->with('error', 'This restaurant has foods. Remove or move them first.');
        }

        // Ջնջել ռեստորանի նկարը
        if ($restaurant->image) {
            Storage::disk('public')->delete($restaurant->image);
        }

        $restaurant->delete();

        return redirect()
            ->route('admin.restaurants.index')
            ->with('success', 'Restaurant deleted successfully!');
    }
}