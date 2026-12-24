<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use RuntimeException;

class ClipYerevanRoadWays extends Command
{
    protected $signature = 'osm:clip-yerevan-roads';

    protected $description = 'Prepare Yerevan road ways for boundary clipping';

    private array $boundaryBounds = [];

    public function handle(\App\Services\Osm\OsmPbfReader $reader): int
    {
        $boundaryPath = storage_path('app/osm/yerevan-boundary.json');
        $roadsPath = storage_path('app/osm/yerevan-road-ways.json');

        foreach ([$boundaryPath, $roadsPath] as $path) {
            if (! is_file($path)) {
                $this->error("File not found: {$path}");

                return self::FAILURE;
            }
        }

        try {
            $boundary = json_decode(
                file_get_contents($boundaryPath),
                true,
                512,
                JSON_THROW_ON_ERROR
            );

            $roads = json_decode(
                file_get_contents($roadsPath),
                true,
                512,
                JSON_THROW_ON_ERROR
            );
        } catch (\JsonException $exception) {
            $this->error('Invalid JSON: '.$exception->getMessage());

            return self::FAILURE;
        }

        $rings = $boundary['rings'] ?? [];

        $longitudes = [];
$latitudes = [];

foreach ($rings as $ring) {
    foreach ($ring as $point) {
        $longitudes[] = (float) $point['longitude'];
        $latitudes[] = (float) $point['latitude'];
    }
}

$this->boundaryBounds = [
    'min_lon' => min($longitudes),
    'max_lon' => max($longitudes),
    'min_lat' => min($latitudes),
    'max_lat' => max($latitudes),
];

        $ways = $roads['ways'] ?? [];

        $roadNodeIds = [];

foreach ($ways as $way) {
    foreach ($way['nodes'] as $nodeId) {
        $roadNodeIds[$nodeId] = true;
    }
}

$this->info('Unique road node IDs: '.count($roadNodeIds));


$pbfPath = storage_path('app/osm/armenia-latest.osm.pbf');

if (! is_file($pbfPath)) {
    $this->error("OSM PBF file not found: {$pbfPath}");

    return self::FAILURE;
}

$this->info('Reading coordinates for road nodes...');

$coordinates = [];

foreach ($reader->read($pbfPath) as $element) {
    if (($element['type'] ?? null) !== 'node') {
        continue;
    }

    $data = $element['data'] ?? [];
    $nodeId = $data['id'] ?? null;

    if ($nodeId === null || ! isset($roadNodeIds[$nodeId])) {
        continue;
    }

    $coordinates[$nodeId] = [
        'longitude' => (float) $data['longitude'],
        'latitude' => (float) $data['latitude'],
    ];
}

$this->info('Road node coordinates found: '.count($coordinates));

$missingNodes = count($roadNodeIds) - count($coordinates);

$this->info("Missing road node coordinates: {$missingNodes}");



$this->info('Input files loaded successfully.');

$this->table(
    ['Data', 'Count'],
    [
        ['Boundary rings', count($rings)],
        ['Road ways', count($ways)],
        ['Unique road nodes', count($roadNodeIds)],
        ['Coordinates found', count($coordinates)],
    ]
);

$this->info('Clipping road ways to Yerevan boundary...');

$clippedWays = [];
$clippedPartCount = 0;

foreach ($ways as $way) {
    $parts = $this->clipWay(
        $way['nodes'],
        $coordinates,
        $rings
    );

    foreach ($parts as $partIndex => $part) {
        $clippedWays[] = [
            'original_way_id' => $way['id'],
            'part_index' => $partIndex,
            'highway' => $way['tags']['highway'] ?? null,
            'tags' => $way['tags'],
            'coordinates' => $part,
        ];

        $clippedPartCount++;
    }
}

$output = [
    'source' => 'armenia-latest.osm.pbf',
    'boundary_relation_id' => $boundary['relation_id'] ?? null,
    'original_way_count' => count($ways),
    'clipped_way_count' => $clippedPartCount,
    'ways' => $clippedWays,
];

$outputPath = storage_path('app/osm/yerevan-clipped-roads.json');

file_put_contents(
    $outputPath,
    json_encode(
        $output,
        JSON_PRETTY_PRINT
        | JSON_UNESCAPED_UNICODE
        | JSON_THROW_ON_ERROR
    )
);

$this->newLine();
$this->info('Clipping completed.');
$this->info('Original ways: '.count($ways));
$this->info('Clipped parts: '.$clippedPartCount);
$this->info("Output: {$outputPath}");

return self::SUCCESS;

    }


private function pointInsideAnyRing(array $point, array $rings): bool
{
    foreach ($rings as $ring) {
        $inside = false;
        $count = count($ring);

        for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
            $xi = (float) $ring[$i]['longitude'];
            $yi = (float) $ring[$i]['latitude'];

            $xj = (float) $ring[$j]['longitude'];
            $yj = (float) $ring[$j]['latitude'];

            $x = $point['longitude'];
            $y = $point['latitude'];

            if (
                (($yi > $y) !== ($yj > $y))
                && (
                    $x < ($xj - $xi) * ($y - $yi)
                    / (($yj - $yi) ?: 1e-15) + $xi
                )
            ) {
                $inside = ! $inside;
            }
        }

        if ($inside) {
            return true;
        }
    }

    return false;
}

private function interpolatePoint(
    array $a,
    array $b,
    float $t
): array {
    return [
        'longitude' => $a['longitude']
            + ($b['longitude'] - $a['longitude']) * $t,

        'latitude' => $a['latitude']
            + ($b['latitude'] - $a['latitude']) * $t,
    ];
}

private function segmentIntersectionParameter(
    array $a,
    array $b,
    array $c,
    array $d
): ?float {
    $rx = $b['longitude'] - $a['longitude'];
    $ry = $b['latitude'] - $a['latitude'];

    $sx = $d['longitude'] - $c['longitude'];
    $sy = $d['latitude'] - $c['latitude'];

    $denominator = $rx * $sy - $ry * $sx;

    if (abs($denominator) < 1e-14) {
        return null;
    }

    $qx = $c['longitude'] - $a['longitude'];
    $qy = $c['latitude'] - $a['latitude'];

    $t = ($qx * $sy - $qy * $sx) / $denominator;
    $u = ($qx * $ry - $qy * $rx) / $denominator;

    $epsilon = 1e-10;

    if (
        $t >= -$epsilon && $t <= 1 + $epsilon
        && $u >= -$epsilon && $u <= 1 + $epsilon
    ) {
        return max(0.0, min(1.0, $t));
    }

    return null;
}


private function getSegmentCutParameters(
    array $a,
    array $b,
    array $rings
): array {
    $parameters = [0.0, 1.0];

    foreach ($rings as $ring) {
        $count = count($ring);

        for ($i = 0; $i < $count - 1; $i++) {
            $c = [
                'longitude' => (float) $ring[$i]['longitude'],
                'latitude' => (float) $ring[$i]['latitude'],
            ];

            $d = [
                'longitude' => (float) $ring[$i + 1]['longitude'],
                'latitude' => (float) $ring[$i + 1]['latitude'],
            ];

            $t = $this->segmentIntersectionParameter(
                $a,
                $b,
                $c,
                $d
            );

            if ($t !== null) {
                $parameters[] = $t;
            }
        }
    }

    sort($parameters);

    $unique = [];

    foreach ($parameters as $parameter) {
        if (
            $unique === []
            || abs($parameter - end($unique)) > 1e-9
        ) {
            $unique[] = $parameter;
        }
    }

    return $unique;
}

private function clipSegmentToRings(
    array $a,
    array $b,
    array $rings
): array {
    $bounds = $this->boundaryBounds;

$segmentMinLon = min($a['longitude'], $b['longitude']);
$segmentMaxLon = max($a['longitude'], $b['longitude']);
$segmentMinLat = min($a['latitude'], $b['latitude']);
$segmentMaxLat = max($a['latitude'], $b['latitude']);

if (
    $segmentMaxLon < $bounds['min_lon'] ||
    $segmentMinLon > $bounds['max_lon'] ||
    $segmentMaxLat < $bounds['min_lat'] ||
    $segmentMinLat > $bounds['max_lat']
) {
    return [];
}
    $parameters = $this->getSegmentCutParameters(
        $a,
        $b,
        $rings
    );

    $clippedSegments = [];

    for ($i = 0; $i < count($parameters) - 1; $i++) {
        $startT = $parameters[$i];
        $endT = $parameters[$i + 1];

        if ($endT - $startT < 1e-10) {
            continue;
        }

        $middleT = ($startT + $endT) / 2;

        $middlePoint = $this->interpolatePoint(
            $a,
            $b,
            $middleT
        );

        if (! $this->pointInsideAnyRing($middlePoint, $rings)) {
            continue;
        }

        $clippedSegments[] = [
            'start' => $this->interpolatePoint($a, $b, $startT),
            'end' => $this->interpolatePoint($a, $b, $endT),
        ];
    }

    return $clippedSegments;
}


private function clipWay(
    array $nodeIds,
    array $coordinates,
    array $rings
): array {
    $parts = [];
    $currentPart = [];

    foreach ($nodeIds as $i => $nodeId) {
        if ($i >= count($nodeIds) - 1) {
            break;
        }

        $nextNodeId = $nodeIds[$i + 1];

        if (
            ! isset($coordinates[$nodeId])
            || ! isset($coordinates[$nextNodeId])
        ) {
            if (count($currentPart) >= 2) {
                $parts[] = $currentPart;
            }

            $currentPart = [];

            continue;
        }

        $a = $coordinates[$nodeId];
        $b = $coordinates[$nextNodeId];

        $segments = $this->clipSegmentToRings(
            $a,
            $b,
            $rings
        );

        foreach ($segments as $segment) {
            $start = $segment['start'];
            $end = $segment['end'];

            $startPoint = $this->buildClippedPoint(
                $start,
                $nodeId,
                $nextNodeId,
                $coordinates
            );

            $endPoint = $this->buildClippedPoint(
                $end,
                $nodeId,
                $nextNodeId,
                $coordinates
            );

            if ($currentPart === []) {
                $currentPart = [$startPoint, $endPoint];

                continue;
            }

            $last = end($currentPart);

            $samePoint = (
                abs($last['longitude'] - $startPoint['longitude']) < 1e-10
                && abs($last['latitude'] - $startPoint['latitude']) < 1e-10
            );

            if ($samePoint) {
                $currentPart[] = $endPoint;
            } else {
                if (count($currentPart) >= 2) {
                    $parts[] = $currentPart;
                }

                $currentPart = [$startPoint, $endPoint];
            }
        }

        if (count($segments) === 0 && count($currentPart) >= 2) {
            $parts[] = $currentPart;
            $currentPart = [];
        }
    }

    if (count($currentPart) >= 2) {
        $parts[] = $currentPart;
    }

    return $parts;
}

private function buildClippedPoint(
    array $point,
    int $startNodeId,
    int $endNodeId,
    array $coordinates
): array {
    foreach ([$startNodeId, $endNodeId] as $nodeId) {
        $original = $coordinates[$nodeId] ?? null;

        if ($original === null) {
            continue;
        }

        if (
            abs($original['longitude'] - $point['longitude']) < 1e-10
            && abs($original['latitude'] - $point['latitude']) < 1e-10
        ) {
            return [
                'node_id' => $nodeId,
                'longitude' => $point['longitude'],
                'latitude' => $point['latitude'],
            ];
        }
    }

    return [
        'node_id' => $this->generateBoundaryNodeId(
            (float) $point['longitude'],
            (float) $point['latitude']
        ),
        'longitude' => $point['longitude'],
        'latitude' => $point['latitude'],
    ];
}

private function generateBoundaryNodeId(
    float $longitude,
    float $latitude
): string {
    $key = number_format($longitude, 7, '.', '')
        . ':'
        . number_format($latitude, 7, '.', '');

    return 'boundary_' . hash('sha256', $key);
}


}
