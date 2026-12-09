<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\Food;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\CartItem;

class CartController extends Controller
{
    public function add(Request $request, Food $food)
    {
        $request->validate([
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
        ]);

        if (!$food->is_available) {
            return back()->with('error', 'This food is currently unavailable.');
        }

        $cart = Cart::firstOrCreate([
            'user_id' => Auth::id(),
        ]);

        $hasDifferentRestaurant = $cart->items()
            ->whereHas('food', function ($query) use ($food) {
                $query->where('restaurant_id', '!=', $food->restaurant_id);
            })
            ->exists();

        if ($hasDifferentRestaurant) {
            return back()->with(
                'error',
                'You can order food from only one restaurant at a time.'
            );
        }

        $quantity = (int) $request->input('quantity', 1);

        $cartItem = $cart->items()
            ->where('food_id', $food->id)
            ->first();

        if ($cartItem) {
            $cartItem->increment('quantity', $quantity);
        } else {
            $cart->items()->create([
                'food_id' => $food->id,
                'quantity' => $quantity,
            ]);
        }

        return back()->with('success', 'Food added to cart!');
    }

    public function index()
    {
        if (auth()->user()->role !== 'customer') {
            abort(403);
        }

        $cart = auth()->user()
            ->cart()
            ->with(['items.food.restaurant'])
            ->first();

        return view('cart.index', compact('cart'));
    }

    public function update(Request $request, CartItem $cartItem)
    {
        if (auth()->user()->role !== 'customer') {
            abort(403);
        }
    
        abort_unless(
            $cartItem->cart->user_id === auth()->id(),
            404
        );          
    
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:99'],
        ]);
    
        $cartItem->update([
            'quantity' => $validated['quantity'],
        ]);
    
        $price = $cartItem->food->discount_price
            ?? $cartItem->food->price;
    
        $cart = $cartItem->cart->load('items.food');
    
        $totalQuantity = $cart->items->sum('quantity');
    
        $totalPrice = $cart->items->sum(function ($item) {
            if (!$item->food) {
                return 0;
            }
    
            $itemPrice = $item->food->discount_price
                ?? $item->food->price;
    
            return $itemPrice * $item->quantity;
        });
    
        return response()->json([
            'success' => true,
            'quantity' => $cartItem->quantity,
            'item_total' => $price * $cartItem->quantity,
            'total_quantity' => $totalQuantity,
            'total_price' => $totalPrice,
        ]);
    }

    public function remove(CartItem $cartItem)
    {
        if (auth()->user()->role !== 'customer') {
            abort(403);
        }

        abort_unless(
            $cartItem->cart->user_id === auth()->id(),
            404
        );

        $cartItem->delete();

        return back()->with('success', 'Food removed from cart!');
    }
}