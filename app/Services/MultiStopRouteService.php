<?php

namespace App\Services;

use RuntimeException;

class MultiStopRouteService
{
    public function __construct(
        private RouteService $routeService
    ) {}

    /**
     * Build a route using the nearest unvisited restaurant.
     *
     * If $initialRestaurantId is provided, that restaurant
     * is the first stop and no courier-to-restaurant distance
     * is included in the billable distance.
     */
    public function buildRoute(
        array $restaurants,
        array $start,
        array $customer,
        ?int $initialRestaurantId = null
    ): array {
        if (empty($restaurants)) {
            throw new RuntimeException('No restaurants provided.');
        }

        $remaining = collect($restaurants)->keyBy('id');

        $current = [
            'latitude' => (float) $start['latitude'],
            'longitude' => (float) $start['longitude'],
        ];

        $orderedStops = [];
        $legs = [];
        $combinedCoordinates = [];

        $totalDistance = 0;
        $totalDuration = 0;
        $billableDistance = 0;
        $billableDuration = 0;

        $firstStop = true;

        // Optional fixed first restaurant for Checkout.
        if ($initialRestaurantId !== null) {
            $initialRestaurant = $remaining->get(
                $initialRestaurantId
            );

            if (!$initialRestaurant) {
                throw new RuntimeException(
                    'Initial restaurant not found.'
                );
            }

            $orderedStops[] = $initialRestaurant;

            $current = [
                'latitude' => (float) $initialRestaurant['latitude'],
                'longitude' => (float) $initialRestaurant['longitude'],
            ];

            $remaining->forget($initialRestaurantId);

            $firstStop = false;
        }

        // Find the nearest remaining restaurant each time.
        while ($remaining->isNotEmpty()) {
            $nearestRestaurant = null;
            $nearestRoute = null;

            foreach ($remaining as $restaurant) {
                $route = $this->routeService->getDrivingRoute(
                    $current['latitude'],
                    $current['longitude'],
                    (float) $restaurant['latitude'],
                    (float) $restaurant['longitude']
                );

                if (
                    $nearestRoute === null ||
                    $route['distance_meters'] <
                        $nearestRoute['distance_meters']
                ) {
                    $nearestRestaurant = $restaurant;
                    $nearestRoute = $route;
                }
            }

            if (!$nearestRestaurant || !$nearestRoute) {
                throw new RuntimeException(
                    'Unable to determine next restaurant.'
                );
            }

            $orderedStops[] = $nearestRestaurant;

            $legs[] = [
                'type' => $firstStop
                    ? 'courier_to_restaurant'
                    : 'restaurant_to_restaurant',
                'restaurant_id' => $nearestRestaurant['id'],
                'route' => $nearestRoute,
            ];

            $totalDistance += $nearestRoute['distance_meters'];
            $totalDuration += $nearestRoute['duration_seconds'];

            // Courier -> first restaurant is not billable.
            if (!$firstStop) {
                $billableDistance +=
                    $nearestRoute['distance_meters'];

                $billableDuration +=
                    $nearestRoute['duration_seconds'];
            }

            if (empty($combinedCoordinates)) {
                $combinedCoordinates =
                    $nearestRoute['coordinates'];
            } else {
                $combinedCoordinates = array_merge(
                    $combinedCoordinates,
                    array_slice($nearestRoute['coordinates'], 1)
                );
            }

            $current = [
                'latitude' => (float) $nearestRestaurant['latitude'],
                'longitude' => (float) $nearestRestaurant['longitude'],
            ];

            $remaining->forget($nearestRestaurant['id']);

            $firstStop = false;
        }

        // Final leg: last restaurant -> customer.
        $customerRoute = $this->routeService->getDrivingRoute(
            $current['latitude'],
            $current['longitude'],
            (float) $customer['latitude'],
            (float) $customer['longitude']
        );

        $legs[] = [
            'type' => 'restaurant_to_customer',
            'route' => $customerRoute,
        ];

        $totalDistance += $customerRoute['distance_meters'];
        $totalDuration += $customerRoute['duration_seconds'];

        $billableDistance += $customerRoute['distance_meters'];
        $billableDuration += $customerRoute['duration_seconds'];

        if (empty($combinedCoordinates)) {
            $combinedCoordinates = $customerRoute['coordinates'];
        } else {
            $combinedCoordinates = array_merge(
                $combinedCoordinates,
                array_slice($customerRoute['coordinates'], 1)
            );
        }

        return [
            'stops' => $orderedStops,
            'legs' => $legs,

            'coordinates' => $combinedCoordinates,

            'total_distance_meters' => $totalDistance,
            'total_duration_seconds' => $totalDuration,

            'billable_distance_meters' => $billableDistance,
            'billable_duration_seconds' => $billableDuration,
        ];
    }
    
}
