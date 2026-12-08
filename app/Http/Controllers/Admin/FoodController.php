<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Food;
use App\Http\Requests\StoreFoodRequest;
use App\Models\Restaurant;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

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

    public function store(StoreFoodRequest $request, Restaurant $restaurant)
    {
        $validated = $request->validated();
    
        $validated['image'] = $request->file('image')
            ->store('foods', 'public');
    
        $validated['restaurant_id'] = $restaurant->id;
    
        Food::create($validated);
    
        return redirect()
            ->route('admin.restaurants.foods', $restaurant->id)
            ->with('success', 'Food added successfully!');
    }

    public function destroy(Food $food)
    {
        if (
            Schema::hasTable('order_items') &&
            DB::table('order_items')
                ->where('food_id', $food->id)
                ->exists()
        ) {
            $food->update([
                'is_available' => false,
            ]);
    
            return back()->with(
                'success',
                'This food is used in orders and has been deactivated!'
            );
        }
    
        if ($food->image) {
            Storage::disk('public')->delete($food->image);
        }
    
        $food->delete();
    
        return back()->with(
            'success',
            'Food deleted successfully!'
        );
    }

}
