<?php

namespace App\Services;

use RuntimeException;

class DeliveryDistanceService
{
    public function __construct(
        private LocalRoutingService $localRoutingService
    ) {}

    public function getDistanceInMeters(
        float $originLatitude,
        float $originLongitude,
        float $destinationLatitude,
        float $destinationLongitude
    ): float {

        $route = $this->localRoutingService->getDrivingRoute(
            $originLatitude,
            $originLongitude,
            $destinationLatitude,
            $destinationLongitude
        );

        if (
            !$route ||
            !isset($route['distance_meters']) ||
            !is_finite((float) $route['distance_meters'])
        ) {
            throw new RuntimeException(
                'Unable to calculate delivery distance using local routing.'
            );
        }

        return (float) $route['distance_meters'];
    }

    public function calculateDeliveryFee(float $distanceInMeters): int
    {
        if (!is_finite($distanceInMeters) || $distanceInMeters < 0) {
            throw new RuntimeException('Invalid delivery distance.');
        }

        $distanceInKm = $distanceInMeters / 1000;

        $billableKilometers = (int) round($distanceInKm);

        return $billableKilometers * 200;
    }
}
