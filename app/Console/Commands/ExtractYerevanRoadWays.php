<?php

namespace App\Console\Commands;

use App\Services\Osm\OsmPbfReader;
use Illuminate\Console\Command;
use RuntimeException;

class ExtractYerevanRoadWays extends Command
{
    protected $signature = 'osm:extract-yerevan-roads';

    protected $description = 'Extract OSM road ways intersecting Yerevan boundary';

    private array $highwayTypes = [
        'motorway',
        'motorway_link',
        'trunk',
        'trunk_link',
        'primary',
        'primary_link',
        'secondary',
        'secondary_link',
        'tertiary',
        'tertiary_link',
        'unclassified',
        'residential',
        'living_street',
        'service',
    ];

    public function handle(OsmPbfReader $reader): int
    {
        $pbfPath = storage_path('app/osm/armenia-latest.osm.pbf');
        $boundaryPath = storage_path('app/osm/yerevan-boundary.json');

        if (! is_file($pbfPath) || ! is_file($boundaryPath)) {
            $this->error('OSM PBF or Yerevan boundary JSON file not found.');

            return self::FAILURE;
        }

        $boundary = json_decode(
            file_get_contents($boundaryPath),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $rings = $boundary['rings'] ?? [];

        if (count($rings) === 0) {
            $this->error('No boundary rings found.');

            return self::FAILURE;
        }

        $this->info('Loading Yerevan boundary rings...');

        $normalizedRings = [];

        foreach ($rings as $ring) {
            if (count($ring) < 4) {
                continue;
            }

            $normalizedRings[] = array_map(
                fn ($point) => [
                    (float) $point['longitude'],
                    (float) $point['latitude'],
                ],
                $ring
            );
        }

        if ($normalizedRings === []) {
            $this->error('No valid boundary rings found.');

            return self::FAILURE;
        }

        $this->info('Scanning OSM ways...');

        $roadWays = [];
        $totalHighwayWays = 0;
        $intersectingWays = 0;

        foreach ($reader->read($pbfPath) as $element) {
            if (($element['type'] ?? null) !== 'way') {
                continue;
            }

            $data = $element['data'] ?? [];
            $tags = $data['tags'] ?? [];
            $nodes = $data['nodes'] ?? [];

            $highway = $tags['highway'] ?? null;

            if (! in_array($highway, $this->highwayTypes, true)) {
                continue;
            }

            $totalHighwayWays++;

            if (count($nodes) < 2) {
                continue;
            }

            $roadWays[] = [
                'id' => $data['id'],
                'nodes' => $nodes,
                'tags' => $tags,
            ];
        }

        $this->info('Collected eligible road ways: '.count($roadWays));

        /*
         * Collect all node IDs from road ways.
         */
        $neededNodeIds = [];

        foreach ($roadWays as $way) {
            foreach ($way['nodes'] as $nodeId) {
                $neededNodeIds[$nodeId] = true;
            }
        }

        $this->info('Collecting road node coordinates...');

        $coordinates = [];

        foreach ($reader->read($pbfPath) as $element) {
            if (($element['type'] ?? null) !== 'node') {
                continue;
            }

            $data = $element['data'] ?? [];
            $nodeId = $data['id'] ?? null;

            if ($nodeId === null || ! isset($neededNodeIds[$nodeId])) {
                continue;
            }

            $coordinates[$nodeId] = [
                'longitude' => (float) $data['longitude'],
                'latitude' => (float) $data['latitude'],
            ];
        }

        $this->info('Coordinates collected: '.count($coordinates));

        $minLongitude = INF;
$maxLongitude = -INF;
$minLatitude = INF;
$maxLatitude = -INF;

foreach ($normalizedRings as $ring) {
    foreach ($ring as [$longitude, $latitude]) {
        $minLongitude = min($minLongitude, $longitude);
        $maxLongitude = max($maxLongitude, $longitude);
        $minLatitude = min($minLatitude, $latitude);
        $maxLatitude = max($maxLatitude, $latitude);
    }
}

$margin = 0.001;

$minLongitude -= $margin;
$maxLongitude += $margin;
$minLatitude -= $margin;
$maxLatitude += $margin;
        /*
         * Find road ways having at least one segment
         * that intersects the union of the boundary polygons.
         */
        $insideWays = [];

        foreach ($roadWays as $way) {
            $nodes = $way['nodes'];
            $intersects = false;

            for ($i = 0; $i < count($nodes) - 1; $i++) {
                $aId = $nodes[$i];
                $bId = $nodes[$i + 1];

                if (! isset($coordinates[$aId], $coordinates[$bId])) {
                    continue;
                }

                $a = $coordinates[$aId];
                $b = $coordinates[$bId];


                $minSegmentLongitude = min($a['longitude'], $b['longitude']);
                $maxSegmentLongitude = max($a['longitude'], $b['longitude']);
                $minSegmentLatitude = min($a['latitude'], $b['latitude']);
                $maxSegmentLatitude = max($a['latitude'], $b['latitude']);
                
                // Skip segments outside the expanded Yerevan bounding box.
                if (
                    $maxSegmentLongitude < $minLongitude
                    || $minSegmentLongitude > $maxLongitude
                    || $maxSegmentLatitude < $minLatitude
                    || $minSegmentLatitude > $maxLatitude
                ) {
                    continue;
                }
                
                if (
                    $this->pointInsideAnyRing($a, $normalizedRings)
                    || $this->pointInsideAnyRing($b, $normalizedRings)
                    || $this->segmentIntersectsAnyRing($a, $b, $normalizedRings)
                ) {
                    $intersects = true;
                    break;
                }
                
            }

            if ($intersects) {
                $insideWays[] = $way;
                $intersectingWays++;
            }
        }

        $output = [
            'source' => 'armenia-latest.osm.pbf',
            'boundary_relation_id' => $boundary['relation_id'] ?? null,
            'highway_types' => $this->highwayTypes,
            'total_eligible_highway_ways' => $totalHighwayWays,
            'intersecting_way_count' => $intersectingWays,
            'ways' => $insideWays,
        ];

        $outputPath = storage_path('app/osm/yerevan-road-ways.json');

        file_put_contents(
            $outputPath,
            json_encode(
                $output,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            )
        );

        $this->newLine();
        $this->info("Eligible highway ways: {$totalHighwayWays}");
        $this->info("Intersecting ways: {$intersectingWays}");
        $this->info("Output: {$outputPath}");

        return self::SUCCESS;
    }

    private function pointInsideAnyRing(array $point, array $rings): bool
    {
        foreach ($rings as $ring) {
            if ($this->pointInsideRing($point, $ring)) {
                return true;
            }
        }

        return false;
    }

    private function pointInsideRing(array $point, array $ring): bool
    {
        $x = $point['longitude'];
        $y = $point['latitude'];

        $inside = false;
        $count = count($ring);

        for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
            [$xi, $yi] = $ring[$i];
            [$xj, $yj] = $ring[$j];

            $intersects = (
                (($yi > $y) !== ($yj > $y))
                && (
                    $x < ($xj - $xi) * ($y - $yi)
                        / (($yj - $yi) ?: 1e-15) + $xi
                )
            );

            if ($intersects) {
                $inside = ! $inside;
            }
        }

        return $inside;
    }

    private function segmentIntersectsAnyRing(
        array $a,
        array $b,
        array $rings
    ): bool {
        foreach ($rings as $ring) {
            $count = count($ring);

            for ($i = 0; $i < $count - 1; $i++) {
                $c = [
                    'longitude' => $ring[$i][0],
                    'latitude' => $ring[$i][1],
                ];

                $d = [
                    'longitude' => $ring[$i + 1][0],
                    'latitude' => $ring[$i + 1][1],
                ];

                if ($this->segmentsIntersect($a, $b, $c, $d)) {
                    return true;
                }
            }
        }

        return false;
    }

    private function segmentsIntersect(
        array $a,
        array $b,
        array $c,
        array $d
    ): bool {
        $orientation = function ($p, $q, $r): float {
            return (
                ($q['latitude'] - $p['latitude'])
                * ($r['longitude'] - $q['longitude'])
                -
                ($q['longitude'] - $p['longitude'])
                * ($r['latitude'] - $q['latitude'])
            );
        };

        $onSegment = function ($p, $q, $r): bool {
            return (
                $q['longitude'] <= max($p['longitude'], $r['longitude'])
                && $q['longitude'] >= min($p['longitude'], $r['longitude'])
                && $q['latitude'] <= max($p['latitude'], $r['latitude'])
                && $q['latitude'] >= min($p['latitude'], $r['latitude'])
            );
        };

        $o1 = $orientation($a, $b, $c);
        $o2 = $orientation($a, $b, $d);
        $o3 = $orientation($c, $d, $a);
        $o4 = $orientation($c, $d, $b);

        if (
            (($o1 > 0 && $o2 < 0) || ($o1 < 0 && $o2 > 0))
            && (($o3 > 0 && $o4 < 0) || ($o3 < 0 && $o4 > 0))
        ) {
            return true;
        }

        $epsilon = 1e-12;

        if (abs($o1) < $epsilon && $onSegment($a, $c, $b)) {
            return true;
        }

        if (abs($o2) < $epsilon && $onSegment($a, $d, $b)) {
            return true;
        }

        if (abs($o3) < $epsilon && $onSegment($c, $a, $d)) {
            return true;
        }

        if (abs($o4) < $epsilon && $onSegment($c, $b, $d)) {
            return true;
        }

        return false;
    }
}
