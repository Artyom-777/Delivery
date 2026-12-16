<?php

namespace App\Jobs;

use App\Models\Payment;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\StripeClient;
use Throwable;

class RefundOrderPayment implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public array $backoff = [10, 30, 60, 120, 300];

    public function __construct(
        public int $paymentId
    ) {}

    public function handle(): void
    {
        $payment = DB::transaction(function () {
            $payment = Payment::whereKey($this->paymentId)
                ->lockForUpdate()
                ->first();

            if (!$payment || $payment->status === 'refunded') {
                return null;
            }

            if (
                $payment->provider !== 'stripe' ||
                !$payment->transaction_id ||
                !in_array($payment->status, [
                    'succeeded',
                    'refund_pending',
                    'refund_failed',
                ], true)
            ) {
                return null;
            }

            $metadata = $payment->metadata ?? [];

            $metadata['refund_requested_at'] ??= now()->toISOString();

            $payment->update([
                'status' => 'refund_pending',
                'metadata' => $metadata,
            ]);

            return $payment;
        });

        if (!$payment) {
            return;
        }

        try {
            $stripe = new StripeClient(
                config('services.stripe.secret')
            );

            $refund = $stripe->refunds->create(
                [
                    'payment_intent' => $payment->transaction_id,
                ],
                [
                    'idempotency_key' =>
                        'courier-failure-refund-payment-' . $payment->id,
                ]
            );

            $metadata = $payment->metadata ?? [];

            $metadata['stripe_refund_id'] = $refund->id;
            $metadata['refund_status'] = $refund->status;
            $metadata['refund_updated_at'] = now()->toISOString();

            $payment->update([
                'status' => $refund->status === 'succeeded'
                    ? 'refunded'
                    : ($refund->status === 'failed'
                        ? 'refund_failed'
                        : 'refund_pending'),
                'metadata' => $metadata,
            ]);

            Log::info('Stripe refund processed.', [
                'payment_id' => $payment->id,
                'refund_id' => $refund->id,
                'refund_status' => $refund->status,
            ]);

        } catch (Throwable $e) {
            Log::error('Stripe refund request failed.', [
                'payment_id' => $payment->id,
                'error' => $e->getMessage(),
            ]);

            throw $e;
        }
    }
}
