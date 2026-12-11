<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

class CourierMovementSimulator
{
    private function routeKey(int $deliveryId): string
    {
        return "delivery:{$deliveryId}:simulation";
    }

    private function locationKey(int $deliveryId): string
    {
        return "delivery:{$deliveryId}:simulated_location";
    }

    private function normalizeCoordinates(array $coordinates): array
    {
        if (count($coordinates) < 2) {
            throw new InvalidArgumentException(
                'A route must contain at least two coordinates.'
            );
        }

        $route = [];

        foreach ($coordinates as $coordinate) {
            if (
                !isset($coordinate['latitude']) ||
                !isset($coordinate['longitude'])
            ) {
                throw new InvalidArgumentException(
                    'Invalid route coordinate.'
                );
            }

            $route[] = [
                'latitude' => (float) $coordinate['latitude'],
                'longitude' => (float) $coordinate['longitude'],
            ];
        }

        return $route;
    }

    // Existing single-route simulation.
    public function start(
        int $deliveryId,
        array $coordinates,
        int $durationSeconds = 60
    ): void {
        if ($durationSeconds < 1) {
            throw new InvalidArgumentException(
                'Simulation duration must be at least one second.'
            );
        }

        $route = $this->normalizeCoordinates($coordinates);

        Cache::put(
            $this->routeKey($deliveryId),
            [
                'coordinates' => $route,
                'started_at' => now()->timestamp,
                'duration_seconds' => $durationSeconds,
            ],
            now()->addHours(2)
        );

        Cache::put(
            $this->locationKey($deliveryId),
            [
                'latitude' => $route[0]['latitude'],
                'longitude' => $route[0]['longitude'],
                'arrived' => false,
                'stage' => 'moving',
                'progress' => 0,
            ],
            now()->addHours(2)
        );
    }

    // Complete journey: Courier -> Restaurant -> Customer.
    public function startJourney(
        int $deliveryId,
        array $restaurantRoute,
        array $customerRoute,
        int $restaurantDuration,
        int $customerDuration,
        int $stopSeconds = 5
    ): void {
        if (
            $restaurantDuration < 1 ||
            $customerDuration < 1 ||
            $stopSeconds < 0
        ) {
            throw new InvalidArgumentException(
                'Invalid journey duration.'
            );
        }

        $firstRoute = $this->normalizeCoordinates(
            $restaurantRoute
        );

        $secondRoute = $this->normalizeCoordinates(
            $customerRoute
        );

        Cache::put(
            $this->routeKey($deliveryId),
            [
                'type' => 'journey',
                'restaurant_route' => $firstRoute,
                'customer_route' => $secondRoute,
                'restaurant_duration' => $restaurantDuration,
                'stop_seconds' => $stopSeconds,
                'customer_duration' => $customerDuration,
                'started_at' => now()->timestamp,
            ],
            now()->addHours(2)
        );

        Cache::put(
            $this->locationKey($deliveryId),
            [
                'latitude' => $firstRoute[0]['latitude'],
                'longitude' => $firstRoute[0]['longitude'],
                'arrived' => false,
                'stage' => 'to_restaurant',
                'progress' => 0,
            ],
            now()->addHours(2)
        );
    }

    public function getCurrentPosition(int $deliveryId): ?array
    {
        $simulation = Cache::get(
            $this->routeKey($deliveryId)
        );

        if (!$simulation) {
            return null;
        }

        $elapsed = max(
            0,
            now()->timestamp - $simulation['started_at']
        );

        // New two-route journey.
        if (($simulation['type'] ?? null) === 'journey') {
            $restaurantDuration =
                $simulation['restaurant_duration'];

            $stopSeconds = $simulation['stop_seconds'];

            $customerDuration =
                $simulation['customer_duration'];

            $totalDuration =
                $restaurantDuration +
                $stopSeconds +
                $customerDuration;

            if ($elapsed < $restaurantDuration) {
                $progress = $elapsed / $restaurantDuration;

                $position = $this->interpolatePosition(
                    $simulation['restaurant_route'],
                    $progress
                );

                $stage = 'to_restaurant';

            } elseif (
                $elapsed < $restaurantDuration + $stopSeconds
            ) {
                // Courier stays at the restaurant.
                $position = end(
                    $simulation['restaurant_route']
                );

                $stage = 'waiting_at_restaurant';

            } elseif ($elapsed < $totalDuration) {
                $customerElapsed =
                    $elapsed -
                    $restaurantDuration -
                    $stopSeconds;

                $progress = min(
                    1,
                    $customerElapsed / $customerDuration
                );

                $position = $this->interpolatePosition(
                    $simulation['customer_route'],
                    $progress
                );

                $stage = 'to_customer';

            } else {
                $position = end(
                    $simulation['customer_route']
                );

                $stage = 'arrived';
            }

            $overallProgress = min(
                100,
                ($elapsed / $totalDuration) * 100
            );

            $result = [
                'latitude' => $position['latitude'],
                'longitude' => $position['longitude'],
                'arrived' => $stage === 'arrived',
                'stage' => $stage,
                'progress' => round($overallProgress, 2),
            ];

            Cache::put(
                $this->locationKey($deliveryId),
                $result,
                now()->addHours(2)
            );

            return $result;
        }

        // Old single-route simulation.
        $duration = $simulation['duration_seconds'];

        $progress = min(
            1,
            $elapsed / $duration
        );

        $position = $this->interpolatePosition(
            $simulation['coordinates'],
            $progress
        );

        $result = [
            'latitude' => $position['latitude'],
            'longitude' => $position['longitude'],
            'arrived' => $progress >= 1,
            'stage' => $progress >= 1 ? 'arrived' : 'moving',
            'progress' => round($progress * 100, 2),
        ];

        Cache::put(
            $this->locationKey($deliveryId),
            $result,
            now()->addHours(2)
        );

        return $result;
    }

    private function interpolatePosition(
        array $coordinates,
        float $progress
    ): array {
        $segments = [];
        $totalDistance = 0;

        for ($i = 0; $i < count($coordinates) - 1; $i++) {
            $distance = $this->distance(
                $coordinates[$i],
                $coordinates[$i + 1]
            );

            $segments[] = $distance;
            $totalDistance += $distance;
        }

        if ($totalDistance <= 0) {
            return $coordinates[0];
        }

        $targetDistance = $totalDistance * $progress;
        $traversedDistance = 0;

        foreach ($segments as $index => $segmentDistance) {
            if (
                $traversedDistance + $segmentDistance >=
                $targetDistance
            ) {
                $segmentProgress = $segmentDistance > 0
                    ? ($targetDistance - $traversedDistance)
                        / $segmentDistance
                    : 0;

                $start = $coordinates[$index];
                $end = $coordinates[$index + 1];

                return [
                    'latitude' => $start['latitude']
                        + ($end['latitude'] - $start['latitude'])
                        * $segmentProgress,

                    'longitude' => $start['longitude']
                        + ($end['longitude'] - $start['longitude'])
                        * $segmentProgress,
                ];
            }

            $traversedDistance += $segmentDistance;
        }

        return $coordinates[count($coordinates) - 1];
    }

    private function distance(array $a, array $b): float
    {
        $earthRadius = 6371000;

        $lat1 = deg2rad($a['latitude']);
        $lat2 = deg2rad($b['latitude']);

        $latDifference = deg2rad(
            $b['latitude'] - $a['latitude']
        );

        $lonDifference = deg2rad(
            $b['longitude'] - $a['longitude']
        );

        $value = sin($latDifference / 2) ** 2
            + cos($lat1) * cos($lat2)
            * sin($lonDifference / 2) ** 2;

        return 2 * $earthRadius * atan2(
            sqrt($value),
            sqrt(1 - $value)
        );
    }
}
