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


public function startMultiStopJourney(
    int $deliveryId,
    array $legs,
    int $legDurationSeconds = 15
): void {
    if (empty($legs)) {
        throw new InvalidArgumentException('Journey legs are empty.');
    }

    if ($legDurationSeconds < 1) {
        throw new InvalidArgumentException('Invalid leg duration.');
    }

    $normalizedLegs = [];

    foreach ($legs as $leg) {
        if (
            empty($leg['type']) ||
            empty($leg['route']['coordinates'])
        ) {
            throw new InvalidArgumentException('Invalid journey leg.');
        }

        $normalizedLegs[] = [
            'type' => $leg['type'],
            'restaurant_id' => $leg['restaurant_id'] ?? null,
            'coordinates' => $this->normalizeCoordinates(
                $leg['route']['coordinates']
            ),
            'duration_seconds' => $legDurationSeconds,
        ];
    }

    Cache::put(
        $this->routeKey($deliveryId),
        [
            'type' => 'multi_stop',
            'legs' => $normalizedLegs,
            'current_leg' => 0,
            'started_at' => now()->timestamp,
            'leg_started_at' => now()->timestamp,
            'waiting' => false,
        ],
        now()->addHours(2)
    );

    $firstCoordinate = $normalizedLegs[0]['coordinates'][0];

    Cache::put(
        $this->locationKey($deliveryId),
        [
            'latitude' => $firstCoordinate['latitude'],
            'longitude' => $firstCoordinate['longitude'],
            'arrived' => false,
            'stage' => 'moving',
            'progress' => 0,
            'current_leg' => 0,
        ],
        now()->addHours(2)
    );
}


    public function startCustomerLeg(int $deliveryId): void
    {
        $simulation = Cache::get($this->routeKey($deliveryId));

        if (!$simulation || ($simulation['type'] ?? null) !== 'journey') {
            throw new InvalidArgumentException('Journey not found.');
        }

        $simulation['customer_started_at'] = now()->timestamp;

        Cache::put(
            $this->routeKey($deliveryId),
            $simulation,
            now()->addHours(2)
        );

        $restaurantPosition = end($simulation['restaurant_route']);

        Cache::put(
            $this->locationKey($deliveryId),
            [
                'latitude' => $restaurantPosition['latitude'],
                'longitude' => $restaurantPosition['longitude'],
                'arrived' => false,
                'stage' => 'to_customer',
                'progress' => 0,
            ],
            now()->addHours(2)
        );
    }

    public function getJourneyEndpoints(int $deliveryId): ?array
    {
        $simulation = Cache::get($this->routeKey($deliveryId));

        if (
            !$simulation ||
            ($simulation['type'] ?? null) !== 'journey'
        ) {
            return null;
        }

        $restaurantRoute = $simulation['restaurant_route'];
        $customerRoute = $simulation['customer_route'];

        $restaurant = end($restaurantRoute);
        $customer = end($customerRoute);

        return [
            'restaurant' => $restaurant,
            'customer' => $customer,
        ];
    }

    public function getCurrentPosition(int $deliveryId): ?array
    {
        $simulation = Cache::get($this->routeKey($deliveryId));
    
        if (!$simulation) {
            return null;
        }


        if (($simulation['type'] ?? null) === 'multi_stop') {

            $currentLegIndex = $simulation['current_leg'] ?? 0;
            $legs = $simulation['legs'] ?? [];

            if (!isset($legs[$currentLegIndex])) {
                return null;
            }

            $leg = $legs[$currentLegIndex];
            $coordinates = $leg['coordinates'];
            $duration = max(1, $leg['duration_seconds']);

            // Եթե կուրյերը կանգնած է ռեստորանում կամ հասել է հաճախորդին։
            if ($simulation['waiting'] ?? false) {
                return Cache::get($this->locationKey($deliveryId));
            }

            $elapsed = max(
                0,
                now()->timestamp - $simulation['leg_started_at']
            );

            $progress = min(1, $elapsed / $duration);

            $position = $this->interpolatePosition(
                $coordinates,
                $progress
            );

            $arrived = $progress >= 1;

            $isCustomerLeg = $leg['type'] === 'restaurant_to_customer';

            if ($arrived) {
                $simulation['waiting'] = true;
            }

            Cache::put(
                $this->routeKey($deliveryId),
                $simulation,
                now()->addHours(2)
            );

            $result = [
                'latitude' => $position['latitude'],
                'longitude' => $position['longitude'],
                'arrived' => $arrived,
                'stage' => $arrived
                    ? ($isCustomerLeg ? 'arrived_customer' : 'waiting_at_restaurant')
                    : 'moving',
                'progress' => round($progress * 100, 2),
                'current_leg' => $currentLegIndex,
                'restaurant_id' => $leg['restaurant_id'] ?? null,
            ];

            Cache::put(
                $this->locationKey($deliveryId),
                $result,
                now()->addHours(2)
            );

            return $result;
        }

    
        if (($simulation['type'] ?? null) === 'journey') {
    
            $restaurantDuration = $simulation['restaurant_duration'];
            $restaurantElapsed = max(
                0,
                now()->timestamp - $simulation['started_at']
            );
    
            if (!isset($simulation['customer_started_at'])) {
    
                $progress = min(
                    1,
                    $restaurantElapsed / $restaurantDuration
                );
    
                $position = $this->interpolatePosition(
                    $simulation['restaurant_route'],
                    $progress
                );
    
                $arrived = $progress >= 1;
    
                $result = [
                    'latitude' => $position['latitude'],
                    'longitude' => $position['longitude'],
                    'arrived' => false,
                    'stage' => $arrived ? 'waiting_at_restaurant' : 'to_restaurant',
                    'progress' => round($progress * 50, 2),
                ];
    
            } else {
    
                $customerElapsed = max(
                    0,
                    now()->timestamp - $simulation['customer_started_at']
                );
    
                $customerDuration = $simulation['customer_duration'];
    
                $progress = min(
                    1,
                    $customerElapsed / $customerDuration
                );
    
                $position = $this->interpolatePosition(
                    $simulation['customer_route'],
                    $progress
                );
    
                $result = [
                    'latitude' => $position['latitude'],
                    'longitude' => $position['longitude'],
                    'arrived' => $progress >= 1,
                    'stage' => $progress >= 1 ? 'arrived' : 'to_customer',
                    'progress' => round(50 + ($progress * 50), 2),
                ];
            }
    
            Cache::put(
                $this->locationKey($deliveryId),
                $result,
                now()->addHours(2)
            );
    
            return $result;
        }
    
        // Existing single-route simulation.
        $elapsed = max(
            0,
            now()->timestamp - $simulation['started_at']
        );
    
        $duration = $simulation['duration_seconds'];
    
        $progress = min(1, $elapsed / $duration);
    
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


    public function advanceToNextLeg(int $deliveryId): array
    {
        $simulation = Cache::get($this->routeKey($deliveryId));

        if (!$simulation || ($simulation['type'] ?? null) !== 'multi_stop') {
            throw new \RuntimeException('Multi-stop simulation not found.');
        }

        if (!($simulation['waiting'] ?? false)) {
            throw new \RuntimeException('Courier has not arrived at the current stop.');
        }

        $currentLegIndex = $simulation['current_leg'] ?? 0;
        $currentLeg = $simulation['legs'][$currentLegIndex] ?? null;

        if (!$currentLeg) {
            throw new \RuntimeException('Current route leg not found.');
        }

        // Հաճախորդի մոտ հասնելուց հետո հաջորդ հատված չկա։
        if ($currentLeg['type'] === 'restaurant_to_customer') {
            throw new \RuntimeException('Courier has already reached the customer.');
        }

        $nextLegIndex = $currentLegIndex + 1;
        $nextLeg = $simulation['legs'][$nextLegIndex] ?? null;

        if (!$nextLeg) {
            throw new \RuntimeException('Next route leg not found.');
        }

        $simulation['current_leg'] = $nextLegIndex;
        $simulation['leg_started_at'] = now()->timestamp;
        $simulation['waiting'] = false;

        Cache::put(
            $this->routeKey($deliveryId),
            $simulation,
            now()->addHours(2)
        );

        $firstCoordinate = $nextLeg['coordinates'][0];

        $result = [
            'latitude' => $firstCoordinate['latitude'],
            'longitude' => $firstCoordinate['longitude'],
            'arrived' => false,
            'stage' => 'moving',
            'progress' => 0,
            'current_leg' => $nextLegIndex,
            'restaurant_id' => $nextLeg['restaurant_id'] ?? null,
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
