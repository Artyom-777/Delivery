<?php

namespace App\Console\Commands;

use App\Services\Osm\OsmPbfReader;
use Illuminate\Console\Command;

class ExtractYerevanBoundary extends Command
{
    protected $signature = 'osm:extract-yerevan-boundary';

    protected $description = 'Extract and reconstruct Yerevan administrative boundary';

    private const RELATION_ID = 364087;

    public function handle(OsmPbfReader $reader): int
    {
        $path = storage_path('app/osm/armenia-latest.osm.pbf');

        if (!is_file($path)) {
            $this->error("OSM file not found: {$path}");
            return self::FAILURE;
        }

        // PASS 1: Find outer way IDs.
        $this->info('Pass 1/3: Finding Yerevan boundary ways...');

        $outerWayIds = [];

        foreach ($reader->read($path) as $element) {
            if (($element['type'] ?? null) !== 'relation') {
                continue;
            }

            $data = $element['data'] ?? [];

            if ((int) ($data['id'] ?? 0) !== self::RELATION_ID) {
                continue;
            }

            foreach ($data['members'] ?? [] as $member) {
                if (
                    ($member['type'] ?? null) === 'way' &&
                    ($member['role'] ?? null) === 'outer'
                ) {
                    $outerWayIds[] = (int) $member['ref'];
                }
            }

            break;
        }

        $outerWayIds = array_values(array_unique($outerWayIds));

        if ($outerWayIds === []) {
            $this->error('No outer ways found in Yerevan relation.');
            return self::FAILURE;
        }

        $this->info('Outer ways found: ' . count($outerWayIds));

        // PASS 2: Read boundary way node references.
        $this->info('Pass 2/3: Reading boundary way nodes...');

        $wantedWayIds = array_fill_keys($outerWayIds, true);
        $ways = [];

        foreach ($reader->read($path) as $element) {
            if (($element['type'] ?? null) !== 'way') {
                continue;
            }

            $data = $element['data'] ?? [];
            $wayId = (int) ($data['id'] ?? 0);

            if (isset($wantedWayIds[$wayId])) {
                $ways[$wayId] = $data['nodes'] ?? [];
            }
        }

        $this->info('Ways found: ' . count($ways));

        if (count($ways) !== count($outerWayIds)) {
            $this->error('Not all boundary ways were found.');
            return self::FAILURE;
        }

        $nodeIds = [];

        foreach ($ways as $wayNodes) {
            foreach ($wayNodes as $nodeId) {
                $nodeIds[$nodeId] = true;
            }
        }

        $this->info('Unique boundary nodes: ' . count($nodeIds));

        // PASS 3: Read coordinates for boundary nodes.
        $this->info('Pass 3/3: Reading boundary node coordinates...');

        $coordinates = [];

        foreach ($reader->read($path) as $element) {
            if (($element['type'] ?? null) !== 'node') {
                continue;
            }

            $data = $element['data'] ?? [];
            $nodeId = (int) ($data['id'] ?? 0);

            if (isset($nodeIds[$nodeId])) {
                $coordinates[$nodeId] = [
                    'latitude' => $data['latitude'],
                    'longitude' => $data['longitude'],
                ];
            }
        }

        $missingNodes = count($nodeIds) - count($coordinates);

        $this->info('Coordinates found: ' . count($coordinates));

        if ($missingNodes > 0) {
            $this->error("Missing node coordinates: {$missingNodes}");
            return self::FAILURE;
        }

        // Reconstruct rings by matching way endpoints.
        $this->info('Reconstructing boundary rings...');


        $remaining = $ways;
        $rings = [];
        $ringWayGroups = [];
        
        while ($remaining !== []) {
            $firstWayId = array_key_first($remaining);
            $ring = array_values($remaining[$firstWayId]);
            $ringWayIds = [$firstWayId];
        
            unset($remaining[$firstWayId]);
        
            if (count($ring) < 2) {
                continue;
            }
        
            $startNode = $ring[0];
            $endNode = $ring[count($ring) - 1];
        
            $guard = count($ways) + 1;
        
            while ($endNode !== $startNode && $guard-- > 0) {
                $matchedWayId = null;
                $matchedNodes = null;
        
                foreach ($remaining as $wayId => $wayNodes) {
                    if (count($wayNodes) < 2) {
                        continue;
                    }
        
                    $first = $wayNodes[0];
                    $last = $wayNodes[count($wayNodes) - 1];
        
                    if ($first === $endNode) {
                        $matchedWayId = $wayId;
                        $matchedNodes = $wayNodes;
                        break;
                    }
        
                    if ($last === $endNode) {
                        $matchedWayId = $wayId;
                        $matchedNodes = array_reverse($wayNodes);
                        break;
                    }
                }
        
                if ($matchedWayId === null) {
                    break;
                }
        
                array_shift($matchedNodes);
                $ring = array_merge($ring, $matchedNodes);
                $ringWayIds[] = $matchedWayId;
        
                $endNode = $ring[count($ring) - 1];
        
                unset($remaining[$matchedWayId]);
            }
        
            $rings[] = $ring;
            $ringWayGroups[] = $ringWayIds;
        }
        

        // Validate closed rings and convert to coordinates.
        $validRings = [];
        $invalidRings = 0;

        foreach ($rings as $ring) {
            if (
                count($ring) < 4 ||
                $ring[0] !== $ring[count($ring) - 1]
            ) {
                $invalidRings++;
                continue;
            }

            $ringCoordinates = [];

            foreach ($ring as $nodeId) {
                $point = $coordinates[$nodeId];

                $ringCoordinates[] = [
                    'latitude' => $point['latitude'],
                    'longitude' => $point['longitude'],
                ];
            }

            $validRings[] = $ringCoordinates;
        }

        // Save JSON.
        $outputPath = storage_path('app/osm/yerevan-boundary.json');

        if (!is_dir(dirname($outputPath))) {
            mkdir(dirname($outputPath), 0755, true);
        }

        file_put_contents(
            $outputPath,
            json_encode(
                [
                    'relation_id' => self::RELATION_ID,
                    'outer_way_count' => count($outerWayIds),
                    'found_way_count' => count($ways),
                    'node_count' => count($coordinates),
                    'ring_count' => count($rings),
                    'valid_ring_count' => count($validRings),
                    'invalid_ring_count' => $invalidRings,
                    'ring_way_ids' => $ringWayGroups,
                    'rings' => $validRings,
                ],
                JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR
            )
        );

        $this->newLine();

        $this->table(
            ['Metric', 'Value'],
            [
                ['Expected outer ways', count($outerWayIds)],
                ['Found ways', count($ways)],
                ['Unique nodes', count($nodeIds)],
                ['Coordinates found', count($coordinates)],
                ['Missing coordinates', $missingNodes],
                ['Rings reconstructed', count($rings)],
                ['Valid closed rings', count($validRings)],
                ['Invalid/open rings', $invalidRings],
            ]
        );

        $this->info("Output: {$outputPath}");

        if ($validRings === []) {
            $this->error('No valid closed boundary ring was reconstructed.');
            return self::FAILURE;
        }

        return self::SUCCESS;
    }
}
