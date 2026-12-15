<?php

namespace App\Jobs;

use App\Models\Delivery;
use App\Services\CourierMovementSimulator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;

class StartCustomerDelivery implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $deliveryId)
    {
    }

    public function handle(CourierMovementSimulator $simulator): void
    {
        DB::transaction(function () use ($simulator) {

            $delivery = Delivery::whereKey($this->deliveryId)
                ->lockForUpdate()
                ->first();

            if (!$delivery || $delivery->status !== 'at_restaurant') {
                return;
            }

            if (!$delivery->restaurant_arrived_at) {
                return;
            }

            // Start the restaurant -> customer simulation.
            $simulator->startCustomerLeg($delivery->id);

            $delivery->update([
                'status' => 'on_the_way',
                'picked_up_at' => now(),
            ]);
        });
    }
}
