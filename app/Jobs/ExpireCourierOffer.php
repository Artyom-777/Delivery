<?php

namespace App\Jobs;

use App\Models\CourierDeliveryOffer;
use App\Services\CourierAssignmentService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

class ExpireCourierOffer implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public int $offerId
    ) {}

    public function handle(
        CourierAssignmentService $assignmentService
    ): void {
        $deliveryId = DB::transaction(function () {
            $offer = CourierDeliveryOffer::query()
                ->whereKey($this->offerId)
                ->lockForUpdate()
                ->first();

            if (    
                !$offer ||
                $offer->status !== 'pending' ||
                $offer->expires_at->isFuture()
            ) {
                return null;
            }

            $offer->update([
                'status' => 'expired',
                'responded_at' => now(),
            ]);

            return $offer->delivery_id;
        });

        if ($deliveryId) {
            $assignmentService->offerToNextCourier($deliveryId);
        }
    }
}