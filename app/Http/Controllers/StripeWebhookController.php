<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Stripe\Webhook;
use Stripe\Exception\SignatureVerificationException;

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
                Log::info('Stripe payment succeeded.', [
                    'payment_intent_id' => $event->data->object->id,
                ]);
                break;

            case 'payment_intent.payment_failed':
                Log::warning('Stripe payment failed.', [
                    'payment_intent_id' => $event->data->object->id,
                ]);
                break;
        }

        return response()->json([
            'received' => true
        ]);
    }
}
