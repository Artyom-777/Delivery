<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Models\Payment;
use App\Models\Order;
use App\Models\Delivery;
use App\Services\CourierAssignmentService;
use Stripe\Webhook;
use Stripe\Exception\SignatureVerificationException;

class StripeWebhookController extends Controller
{
    public function handle(
        Request $request,
        CourierAssignmentService $assignmentService
    ) {
        $payload = $request->getContent();
        $signature = $request->header('Stripe-Signature');

        try {
            $event = Webhook::constructEvent(
                $payload,
                $signature,
                config('services.stripe.webhook_secret')
            );
        } catch (\UnexpectedValueException $e) {
            return response()->json([
                'error' => 'Invalid payload'
            ], 400);
        } catch (SignatureVerificationException $e) {
            return response()->json([
                'error' => 'Invalid Stripe signature'
            ], 400);
        }

        switch ($event->type) {

            case 'payment_intent.succeeded':

                $paymentIntent = $event->data->object;

                try {
                    DB::transaction(function () use ($paymentIntent) {

                        $payment = Payment::where(
                            'provider',
                            'stripe'
                        )->where(
                            'transaction_id',
                            $paymentIntent->id
                        )->lockForUpdate()->first();

                        if (!$payment) {
                            Log::error('Payment record not found.', [
                                'payment_intent_id' => $paymentIntent->id,
                            ]);

                            throw new \UnexpectedValueException(
                                'Payment record not found.'
                            );
                        }

                        if (
                            (int) $paymentIntent->amount !==
                                (int) round((float) $payment->amount * 100) ||
                            strtolower($paymentIntent->currency) !==
                                strtolower($payment->currency)
                        ) {
                            Log::error('Payment amount or currency mismatch.', [
                                'payment_intent_id' => $paymentIntent->id,
                                'expected_amount' => (int) round(
                                    (float) $payment->amount * 100
                                ),
                                'received_amount' => $paymentIntent->amount,
                                'expected_currency' => $payment->currency,
                                'received_currency' => $paymentIntent->currency,
                            ]);

                            throw new \UnexpectedValueException(
                                'Payment amount or currency mismatch.'
                            );
                        }

                        $payment->update([
                            'status' => 'succeeded',
                            'paid_at' => now(),
                        ]);

                        $order = Order::where('id', $payment->order_id)
                            ->lockForUpdate()
                            ->first();

                        if (
                            $order &&
                            in_array($order->status, ['pending', 'paid'], true)
                        ) {
                            if ($order->status === 'pending') {
                                $order->update([
                                    'status' => 'paid',
                                ]);
                            }

                            Delivery::firstOrCreate(
                                ['order_id' => $order->id],
                                ['status' => 'pending']
                            );
                        }

                        Log::info('Payment successfully recorded.', [
                            'payment_intent_id' => $paymentIntent->id,
                            'order_id' => $payment->order_id,
                        ]);
                    });

                } catch (\UnexpectedValueException $e) {

                    Log::error('Stripe webhook validation failed.', [
                        'message' => $e->getMessage(),
                        'payment_intent_id' => $paymentIntent->id,
                    ]);

                    return response()->json([
                        'error' => 'Payment validation failed.',
                    ], 400);
                }

                // Run courier assignment AFTER the payment transaction commits.
                try {
                    $assignmentService->assignPendingDeliveries();

                } catch (\Throwable $e) {

                    Log::error('Courier assignment failed after payment.', [
                        'payment_intent_id' => $paymentIntent->id,
                        'error' => $e->getMessage(),
                    ]);

                    return response()->json([
                        'error' => 'Courier assignment failed.',
                    ], 500);
                }

                break;

            case 'payment_intent.payment_failed':

                $paymentIntent = $event->data->object;

                $payment = Payment::where('provider', 'stripe')
                    ->where('transaction_id', $paymentIntent->id)
                    ->first();

                if ($payment && $payment->status !== 'succeeded') {
                    $payment->update([
                        'status' => 'failed',
                    ]);
                }

                Log::warning('Stripe payment failed.', [
                    'payment_intent_id' => $paymentIntent->id,
                ]);

                break;
        }

        return response()->json([
            'received' => true
        ]);
    }
}
