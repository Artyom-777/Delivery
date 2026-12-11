<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class RouteService
{
    public function getDrivingRoute(
        float $originLatitude,
        float $originLongitude,
        float $destinationLatitude,
        float $destinationLongitude
    ): array {

        // OSRM format: longitude,latitude;longitude,latitude

        $origin = number_format($originLongitude, 7, '.', '')
            . ','
            . number_format($originLatitude, 7, '.', '');

        $destination = number_format($destinationLongitude, 7, '.', '')
            . ','
            . number_format($destinationLatitude, 7, '.', '');

        $coordinates = $origin . ';' . $destination;

        $url = "https://router.project-osrm.org/route/v1/driving/{$coordinates}";

        $response = Http::acceptJson()
            ->timeout(20)
            ->get($url, [
                'overview' => 'full',
                'geometries' => 'geojson',
            ]);

        $response->throw();

        $data = $response->json();

        if (
            ($data['code'] ?? null) !== 'Ok' ||
            empty($data['routes'][0])
        ) {
            throw new RuntimeException(
                'Unable to calculate route.'
            );
        }

        $route = $data['routes'][0];

        $routeCoordinates = array_map(
            fn ($coordinate) => [
                'latitude' => (float) $coordinate[1],
                'longitude' => (float) $coordinate[0],
            ],
            $route['geometry']['coordinates']
        );

        return [
            'distance_meters' => (float) $route['distance'],

            'distance_km' => round(
                $route['distance'] / 1000,
                2
            ),

            'duration_seconds' => (float) $route['duration'],

            'duration_minutes' => (int) ceil(
                $route['duration'] / 60
            ),

            'coordinates' => $routeCoordinates,
        ];
    }
}
