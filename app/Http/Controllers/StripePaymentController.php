<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Payment;
use Illuminate\Http\Request;
use Stripe\PaymentIntent;
use Stripe\Stripe;
use Stripe\Exception\ApiErrorException;

class StripePaymentController extends Controller
{
    public function createIntent(Request $request, Order $order)
    {
        if ($order->user_id !== $request->user()->id) {
            abort(403);
        }

        if ($order->status !== 'pending') {
            return response()->json([
                'error' => 'This order cannot be paid.',
            ], 422);
        }

        $amount = (int) round((float) $order->total * 100);

        if ($amount <= 0) {
            return response()->json([
                'error' => 'Invalid payment amount.',
            ], 422);
        }

        Stripe::setApiKey(config('services.stripe.secret'));

        try {
            $intent = PaymentIntent::create([
                'amount' => $amount,
                'currency' => 'amd',
                'automatic_payment_methods' => [
                    'enabled' => true,
                ],
                'metadata' => [
                    'order_id' => (string) $order->id,
                ],
            ], [
                'idempotency_key' => 'order_' . $order->id,
            ]);

            Payment::updateOrCreate(
                [
                    'provider' => 'stripe',
                    'transaction_id' => $intent->id,
                ],
                [
                    'order_id' => $order->id,
                    'amount' => $order->total,
                    'currency' => 'AMD',
                    'status' => 'pending',
                ]
            );

            return response()->json([
                'clientSecret' => $intent->client_secret,
            ]);

        } catch (ApiErrorException $exception) {
            report($exception);

            return response()->json([
                'error' => 'Unable to initialize payment.',
            ], 422);
        }
    }
}