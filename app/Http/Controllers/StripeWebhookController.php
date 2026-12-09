<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use App\Models\Payment;
use App\Models\Order;
use Stripe\Webhook;
use Stripe\Exception\SignatureVerificationException;
use App\Models\Delivery;
use App\Models\CourierProfile;
use App\Models\CourierLocation;

class StripeWebhookController extends Controller
{
    public function handle(Request $request)
    {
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
            
                        return;
                    }

                    if (
                        (int) $paymentIntent->amount !== (int) round((float) $payment->amount * 100) ||
                        strtolower($paymentIntent->currency) !== strtolower($payment->currency)
                    ) {
                        Log::error('Payment amount or currency mismatch.', [
                            'payment_intent_id' => $paymentIntent->id,
                        ]);
            
                        return;
                    }
            
                    $payment->update([
                        'status' => 'succeeded',
                        'paid_at' => now(),
                    ]);
            
                    $order = Order::where('id', $payment->order_id)
                        ->lockForUpdate()
                        ->first();
            
                        if ($order && in_array($order->status, ['pending', 'paid'], true)) {

                            if ($order->status === 'pending') {
                                $order->update([
                                    'status' => 'paid',
                                ]);
                            }
                        
                            Delivery::firstOrCreate(
                                ['order_id' => $order->id],
                                ['status' => 'pending']
                            );

                            $order->loadMissing('items.food.restaurant');

                            $restaurant = $order->items
                                ->first()
                                ?->food
                                ?->restaurant;

                            if (!$restaurant) {
                                Log::error('Restaurant not found for order.', [
                                    'order_id' => $order->id,
                                ]);

                                return;
                            }

                            if (
                                $restaurant->latitude === null ||
                                $restaurant->longitude === null
                            ) {
                                Log::error('Restaurant coordinates are missing.', [
                                    'order_id' => $order->id,
                                    'restaurant_id' => $restaurant->id,
                                ]);
                            
                                return;
                            }

                            $couriers = CourierProfile::query()
                                ->where('approval_status', 'approved')
                                ->where('is_available', true)
                                ->with('user')
                                ->get();

                            $nearestCourier = null;
                            $shortestDistance = PHP_FLOAT_MAX;

                            foreach ($couriers as $courierProfile) {

                                $location = CourierLocation::where(
                                    'courier_id',
                                    $courierProfile->user_id
                                )
                                    ->where('recorded_at', '>=', now()->subMinutes(5))
                                    ->orderByDesc('recorded_at')
                                    ->first();

                                if (!$location) {
                                    continue;
                                }

                                $restaurantLat = deg2rad((float) $restaurant->latitude);
                                $restaurantLng = deg2rad((float) $restaurant->longitude);

                                $courierLat = deg2rad((float) $location->latitude);
                                $courierLng = deg2rad((float) $location->longitude);

                                $latDifference = $courierLat - $restaurantLat;
                                $lngDifference = $courierLng - $restaurantLng;

                                $a = sin($latDifference / 2) ** 2
                                    + cos($restaurantLat)
                                    * cos($courierLat)
                                    * sin($lngDifference / 2) ** 2;

                                $distance = 6371 * 2 * atan2(
                                    sqrt($a),
                                    sqrt(1 - $a)
                                );

                                if ($distance < $shortestDistance) {
                                    $shortestDistance = $distance;
                                    $nearestCourier = $courierProfile;
                                }
                            }

                            // Եթե հասանելի կուրիեր չկա
                            if (!$nearestCourier) {
                                Log::warning('No available courier found.', [
                                    'order_id' => $order->id,
                                ]);

                                return;
                            }

                            // Կրկին ստուգում ենք կուրիերի հասանելիությունը՝
                            // միաժամանակյա նշանակումները կանխելու համար
                            $lockedCourier = CourierProfile::whereKey($nearestCourier->id)
                                ->where('approval_status', 'approved')
                                ->where('is_available', true)
                                ->lockForUpdate()
                                ->first();

                            if (!$lockedCourier) {
                                Log::warning('Courier is no longer available.', [
                                    'order_id' => $order->id,
                                ]);

                                return;
                            }

                            // Գտնում ենք պատվերի առաքումը
                            $delivery = Delivery::where('order_id', $order->id)
                                ->lockForUpdate()
                                ->first();

                            if ($delivery && !$delivery->courier_id) {

                                $delivery->update([
                                    'courier_id' => $lockedCourier->user_id,
                                    'status' => 'assigned',
                                    'assigned_at' => now(),
                                ]);

                                // Կուրիերն այլևս հասանելի չէ նոր պատվերների համար
                                $lockedCourier->update([
                                    'is_available' => false,
                                ]);

                                Log::info('Courier assigned successfully.', [
                                    'order_id' => $order->id,
                                    'courier_id' => $lockedCourier->user_id,
                                ]);
                            }
                        }
            
                    Log::info('Payment successfully recorded.', [
                        'payment_intent_id' => $paymentIntent->id,
                        'order_id' => $payment->order_id,
                    ]);
                });
            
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
