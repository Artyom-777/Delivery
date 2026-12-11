<?php

namespace App\Jobs;

use App\Models\Delivery;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class StartCustomerDelivery implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public int $deliveryId
    ) {}

    public function handle(): void
    {
        $delivery = Delivery::find($this->deliveryId);

        if (!$delivery) {
            return;
        }

        // Continue only if the courier is still at the restaurant.
        if ($delivery->status !== 'at_restaurant') {
            return;
        }

        $delivery->status = 'on_the_way';
        $delivery->picked_up_at = now();
        $delivery->save();
    }
}
