<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class BuildYerevanRoadGraph extends Command
{
    protected $signature = 'osm:build-yerevan-graph';

    protected $description = 'Build Yerevan road graph from clipped OSM roads';

    public function handle(): int
    {
        $path = storage_path('app/osm/yerevan-clipped-roads.json');

        if (! is_file($path)) {
            $this->error('Clipped roads file not found.');

            return self::FAILURE;
        }

        $data = json_decode(
            file_get_contents($path),
            true
        );

        if (! is_array($data) || ! isset($data['ways'])) {
            $this->error('Invalid clipped roads JSON.');

            return self::FAILURE;
        }

        $ways = $data['ways'];

        $nodes = [];

        $nodeWays = [];

foreach ($ways as $way) {
    $wayId = (string) $way['original_way_id'];

    foreach ($way['coordinates'] as $point) {
        $nodeId = (string) $point['node_id'];

        $nodeWays[$nodeId][$wayId] = true;
    }
}

$sharedNodes = 0;

foreach ($nodeWays as $wayIds) {
    if (count($wayIds) > 1) {
        $sharedNodes++;
    }
}

$this->info('Nodes shared by multiple ways: '.$sharedNodes);

foreach ($ways as $way) {
    foreach ($way['coordinates'] as $point) {
        $nodeId = (string) $point['node_id'];

        $nodes[$nodeId] = [
            'id' => $nodeId,
            'longitude' => (float) $point['longitude'],
            'latitude' => (float) $point['latitude'],
        ];
    }
}

$this->info('Unique graph nodes: '.count($nodes));

$nodeCoordinateErrors = 0;

foreach ($ways as $way) {
    foreach ($way['coordinates'] as $point) {
        $nodeId = (string) $point['node_id'];

        if (
            abs($nodes[$nodeId]['longitude'] - (float) $point['longitude']) > 0.0000001 ||
            abs($nodes[$nodeId]['latitude'] - (float) $point['latitude']) > 0.0000001
        ) {
            $nodeCoordinateErrors++;
        }
    }
}

$this->info('Node coordinate mismatches: '.$nodeCoordinateErrors);

        $this->info('Clipped road parts loaded: '.count($ways));

        $edges = [];

        $onewayStats = [
            'oneway_yes' => 0,
            'oneway_reverse' => 0,
            'bidirectional' => 0,
        ];
        
        foreach ($ways as $way) {
            $tags = $way['tags'] ?? [];
            $oneway = $tags['oneway'] ?? null;
        
            if ($oneway === '-1') {
                $onewayStats['oneway_reverse']++;
            } elseif (
                $oneway === 'yes' ||
                $oneway === '1' ||
                $oneway === 'true' ||
                ($oneway === null && ($tags['junction'] ?? null) === 'roundabout')
            ) {
                $onewayStats['oneway_yes']++;
            } else {
                $onewayStats['bidirectional']++;
            }
        }
        
        $this->table(
            ['Road direction', 'Ways'],
            [
                ['One-way forward', $onewayStats['oneway_yes']],
                ['One-way reverse', $onewayStats['oneway_reverse']],
                ['Bidirectional', $onewayStats['bidirectional']],
            ]
        );

foreach ($ways as $way) {
    $points = $way['coordinates'];
    $tags = $way['tags'] ?? [];

    $oneway = $tags['oneway'] ?? null;

    $isOneway = (
        $oneway === 'yes'
        || $oneway === '1'
        || $oneway === 'true'
        || (
            $oneway === null
            && ($tags['junction'] ?? null) === 'roundabout'
        )
    );

    $isReverseOneway = $oneway === '-1';

    for ($i = 0; $i < count($points) - 1; $i++) {
        $a = $points[$i];
        $b = $points[$i + 1];

        $from = (string) $a['node_id'];
        $to = (string) $b['node_id'];

        if ($from === $to) {
            continue;
        }

        $distance = $this->calculateDistance(
            (float) $a['latitude'],
            (float) $a['longitude'],
            (float) $b['latitude'],
            (float) $b['longitude']
        );
        
        $edge = [
            'from' => $from,
            'to' => $to,
            'way_id' => $way['original_way_id'],
            'highway' => $way['highway'],
            'distance_meters' => round($distance, 2),
        ];

        if ($isReverseOneway) {
            $edges[] = array_merge($edge, [
                'from' => $to,
                'to' => $from,
            ]);
        } else {
            $edges[] = $edge;

            if (! $isOneway) {
                $edges[] = array_merge($edge, [
                    'from' => $to,
                    'to' => $from,
                ]);
            }
        }
    }
}

$this->info('Graph edges: '.count($edges));


$adjacency = [];

foreach ($edges as $edge) {
    $from = $edge['from'];
    $to = $edge['to'];

    // Weakly connected components: հաշվում ենք կապը երկու ուղղությամբ։
    $adjacency[$from][] = $to;
    $adjacency[$to][] = $from;
}

$visited = [];
$components = [];

foreach (array_keys($nodes) as $nodeId) {
    if (isset($visited[$nodeId])) {
        continue;
    }

    $stack = [$nodeId];
    $visited[$nodeId] = true;
    $componentNodes = [];

    while (! empty($stack)) {
        $current = array_pop($stack);
        $componentNodes[] = $current;

        foreach ($adjacency[$current] ?? [] as $neighbor) {
            if (! isset($visited[$neighbor])) {
                $visited[$neighbor] = true;
                $stack[] = $neighbor;
            }
        }
    }

    $components[] = $componentNodes;
}

usort(
    $components,
    fn ($a, $b) => count($b) <=> count($a)
);

$this->info('Connected components: '.count($components));

$this->info('Largest component: '.count($components[0] ?? []));

if (isset($components[1])) {
    $secondComponent = $components[1];

    $latitudes = [];
    $longitudes = [];

    foreach ($secondComponent as $nodeId) {
        $latitudes[] = $nodes[$nodeId]['latitude'];
        $longitudes[] = $nodes[$nodeId]['longitude'];
    }

    $this->table(
        ['Property', 'Value'],
        [
            ['Min latitude', min($latitudes)],
            ['Max latitude', max($latitudes)],
            ['Min longitude', min($longitudes)],
            ['Max longitude', max($longitudes)],
        ]
    );
}

$this->info('Second component: '.count($components[1] ?? []));

if (isset($components[1])) {
    $secondComponent = $components[1];

    $largestComponent = $components[0];

$minimumDistance = INF;
$nearestPair = [];

foreach ($secondComponent as $secondNodeId) {
    $secondNode = $nodes[$secondNodeId];

    foreach ($largestComponent as $mainNodeId) {
        $mainNode = $nodes[$mainNodeId];

        $distance = $this->calculateDistance(
            $secondNode['latitude'],
            $secondNode['longitude'],
            $mainNode['latitude'],
            $mainNode['longitude']
        );

        if ($distance < $minimumDistance) {
            $minimumDistance = $distance;

            $nearestPair = [
                'second_node' => $secondNodeId,
                'main_node' => $mainNodeId,
                'second_latitude' => $secondNode['latitude'],
                'second_longitude' => $secondNode['longitude'],
                'main_latitude' => $mainNode['latitude'],
                'main_longitude' => $mainNode['longitude'],
            ];
        }
    }
}

$this->info('Minimum distance to largest component: '.round($minimumDistance, 2).' meters');

$this->table(
    ['Property', 'Value'],
    collect($nearestPair)
        ->map(fn ($value, $key) => [$key, $value])
        ->values()
        ->toArray()
);

    $secondNodeIds = array_fill_keys($secondComponent, true);

    $secondWayIds = [];

    foreach ($ways as $way) {
        foreach ($way['coordinates'] as $point) {
            $nodeId = (string) $point['node_id'];

            if (isset($secondNodeIds[$nodeId])) {
                $secondWayIds[(string) $way['original_way_id']] = true;
                break;
            }
        }
    }

    $this->info(
        'Second component way count: '.count($secondWayIds)
    );

    $this->line(
        'Way IDs: '.implode(', ', array_keys($secondWayIds))
    );

    $highwayStats = [];

    foreach ($ways as $way) {
        $wayId = (string) $way['original_way_id'];

        if (! isset($secondWayIds[$wayId])) {
            continue;
        }

        $highway = $way['highway'] ?? 'unknown';

        $highwayStats[$highway] =
            ($highwayStats[$highway] ?? 0) + 1;
    }

    ksort($highwayStats);

    $this->table(
        ['Highway type', 'Ways'],
        collect($highwayStats)
            ->map(fn ($count, $type) => [$type, $count])
            ->values()
            ->toArray()
    );

    $this->table(
        ['Node ID', 'Latitude', 'Longitude'],
        array_map(
            fn ($nodeId) => [
                $nodeId,
                $nodes[$nodeId]['latitude'],
                $nodes[$nodeId]['longitude'],
            ],
            array_slice($secondComponent, 0, 20)
        )
    );
}

$this->table(
    ['Component', 'Nodes'],
    collect($components)
        ->take(15)
        ->values()
        ->map(fn ($component, $index) => [
            $index + 1,
            count($component),
        ])
        ->toArray()
);


$edgeLookup = [];

foreach ($edges as $edge) {
    $key = $edge['way_id'].'|'.$edge['from'].'|'.$edge['to'];
    $edgeLookup[$key] = true;
}

$invalidReverseEdges = 0;

foreach ($ways as $way) {
    $tags = $way['tags'] ?? [];
    $oneway = $tags['oneway'] ?? null;

    $isOneway = (
        $oneway === 'yes' ||
        $oneway === '1' ||
        $oneway === 'true' ||
        ($oneway === null && ($tags['junction'] ?? null) === 'roundabout')
    );

    if (!$isOneway) {
        continue;
    }

    $points = $way['coordinates'];

    for ($i = 0; $i < count($points) - 1; $i++) {
        $from = (string) $points[$i]['node_id'];
        $to = (string) $points[$i + 1]['node_id'];

        $reverseKey = $way['original_way_id'].'|'.$to.'|'.$from;

        if (isset($edgeLookup[$reverseKey])) {
            $invalidReverseEdges++;
        }
    }
}

$this->info('Invalid reverse edges on one-way roads: '.$invalidReverseEdges);
$distances = array_column($edges, 'distance_meters');

$this->table(
    ['Property', 'Value'],
    [
        ['Minimum distance (m)', min($distances)],
        ['Maximum distance (m)', max($distances)],
        ['Zero-distance edges', count(array_filter($distances, fn ($distance) => $distance <= 0))],
    ]
);

if (count($edges) > 0) {
    $this->table(
        ['Property', 'Value'],
        [
            ['First edge distance (m)', $edges[0]['distance_meters']],
            ['Total edges', count($edges)],
        ]
    );
}


        return self::SUCCESS;
    }

    private function calculateDistance(
        float $lat1,
        float $lon1,
        float $lat2,
        float $lon2
    ): float {
        $earthRadius = 6371000;
    
        $lat1Rad = deg2rad($lat1);
        $lat2Rad = deg2rad($lat2);
    
        $deltaLat = deg2rad($lat2 - $lat1);
        $deltaLon = deg2rad($lon2 - $lon1);
    
        $a = sin($deltaLat / 2) ** 2
            + cos($lat1Rad)
            * cos($lat2Rad)
            * sin($deltaLon / 2) ** 2;
    
        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));
    
        return $earthRadius * $c;
    }


    
}