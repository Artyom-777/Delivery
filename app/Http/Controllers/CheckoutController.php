<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Cart;
use Illuminate\Http\Request;

class CheckoutController extends Controller
{
    public function index(Request $request)
    {
        $cart = Cart::with([
            'items.food.restaurant'
        ])
        ->where('user_id', auth()->id())
        ->first();

        if (!$cart || $cart->items->isEmpty()) {
            return redirect()->back()->with(
                'error',
                'Your cart is empty.'
            );
        }

        $addresses = Address::where(
            'user_id',
            auth()->id()
        )
        ->orderByDesc('is_default')
        ->get();

        return view('checkout.index', compact(
            'cart',
            'addresses'
        ));
    }
}