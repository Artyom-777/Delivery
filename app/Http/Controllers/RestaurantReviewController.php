<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Restaurant;
use App\Models\RestaurantReview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RestaurantReviewController extends Controller
{
    public function store(Request $request, Restaurant $restaurant)
    {
        abort_unless(
            $request->user()->role === 'customer',
            403
        );

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ]);

        $hasDeliveredOrder = Order::where('user_id', $request->user()->id)
            ->whereHas('items.food', function ($query) use ($restaurant) {
                $query->where('restaurant_id', $restaurant->id);
            })
            ->whereHas('delivery', function ($query) {
                $query->where('status', 'delivered');
            })
            ->exists();

        if (! $hasDeliveredOrder) {
            return back()->with(
                'error',
                'You can only review restaurants you have ordered from.'
            );
        }

        DB::transaction(function () use ($restaurant, $request, $validated) {

            RestaurantReview::updateOrCreate(
                [
                    'restaurant_id' => $restaurant->id,
                    'user_id' => $request->user()->id,
                ],
                [
                    'rating' => $validated['rating'],
                    'comment' => $validated['comment'] ?? null,
                ]
            );
        
            $restaurant->rating_avg = $restaurant->reviews()->avg('rating') ?? 0;
            $restaurant->reviews_count = $restaurant->reviews()->count();
        
            $restaurant->save();
        });

        return back()->with(
            'success',
            'Your review has been submitted successfully!'
        );
    }
}