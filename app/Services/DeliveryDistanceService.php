<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class DeliveryDistanceService
{
    public function getDistanceInMeters(
        float $originLatitude,
        float $originLongitude,
        float $destinationLatitude,
        float $destinationLongitude
    ): float {

        $coordinates = implode(';', [
            "{$originLongitude},{$originLatitude}",
            "{$destinationLongitude},{$destinationLatitude}",
        ]);

        $response = Http::timeout(10)->get(
            "https://router.project-osrm.org/route/v1/driving/{$coordinates}",
            [
                'overview' => 'false',
            ]
        );

        if (!$response->successful()) {
            throw new RuntimeException('OSRM service is unavailable.');
        }

        $data = $response->json();

        if (
            ($data['code'] ?? null) !== 'Ok' ||
            empty($data['routes'][0]['distance'])
        ) {
            throw new RuntimeException('Unable to calculate delivery distance.');
        }

        return (float) $data['routes'][0]['distance'];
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
