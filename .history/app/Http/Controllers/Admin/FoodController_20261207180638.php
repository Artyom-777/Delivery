
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Food;
use App\Models\Restaurant;
use Illuminate\Http\Request;

class FoodController extends Controller
{
    public function index(Restaurant $restaurant)
    {
        $restaurant->load('foods.category');

        $categories = Category::where('is_active', true)->get();

        return view('admin.restaurants.foods', compact(
            'restaurant',
            'categories'
        ));
    }

    public function store(Request $request, Restaurant $restaurant)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category_id' => 'required|exists:categories,id',
            'description' => 'nullable|string',
            'image' => 'required|image|mimes:jpg,jpeg,png,webp|max:2048',
            'price' => 'required|numeric|min:0.01',
            'discount_price' => 'nullable|numeric|min:0.01|lt:price',
        ]);

        $validated['image'] = $request->file('image')
            ->store('foods', 'public');

        $validated['restaurant_id'] = $restaurant->id;

        Food::create($validated);

        return redirect()
            ->route('admin.restaurants.foods', $restaurant->id)
            ->with('success', 'Food added successfully!');
    }
}
