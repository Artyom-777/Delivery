<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;

class ImportYerevanRoadGraph extends Command
{
    protected $signature = 'osm:import-yerevan-graph';

    protected $description = 'Import Yerevan road graph into MySQL';

    public function handle(): int
    {
        $path = storage_path('app/osm/yerevan-clipped-roads.json');

        if (!File::exists($path)) {
            $this->error("OSM file not found: {$path}");
            return self::FAILURE;
        }

        $data = json_decode(File::get($path), true);

        if (!is_array($data) || !isset($data['ways']) || !is_array($data['ways'])) {
            $this->error('Invalid road graph JSON structure.');
            return self::FAILURE;
        }

        $nodes = [];
        $edges = [];

        $earthRadius = 6371000;

        $distance = function (array $a, array $b) use ($earthRadius): float {
            $lat1 = deg2rad((float) $a['latitude']);
            $lat2 = deg2rad((float) $b['latitude']);

            $deltaLat = $lat2 - $lat1;
            $deltaLon = deg2rad(
                (float) $b['longitude'] - (float) $a['longitude']
            );

            $h = sin($deltaLat / 2) ** 2
                + cos($lat1) * cos($lat2)
                * sin($deltaLon / 2) ** 2;

            return 2 * $earthRadius * asin(min(1, sqrt($h)));
        };

        foreach ($data['ways'] as $way) {
            $coordinates = $way['coordinates'] ?? [];

            if (count($coordinates) < 2) {
                continue;
            }

            $wayId = (int) ($way['original_way_id'] ?? 0);
            $highway = $way['highway']
                ?? $way['tags']['highway']
                ?? 'unknown';

            $tags = $way['tags'] ?? [];

            $oneway = strtolower(trim((string) ($tags['oneway'] ?? '')));

            $isRoundabout = ($tags['junction'] ?? '') === 'roundabout';

            $forwardOnly = in_array($oneway, ['yes', '1', 'true'], true)
                || ($oneway === '' && $isRoundabout);

            $reverseOnly = $oneway === '-1';

            foreach ($coordinates as $point) {
                $nodeId = (string) $point['node_id'];

                $nodes[$nodeId] = [
                    'id' => $nodeId,
                    'latitude' => $point['latitude'],
                    'longitude' => $point['longitude'],
                ];
            }

            for ($i = 0; $i < count($coordinates) - 1; $i++) {
                $from = $coordinates[$i];
                $to = $coordinates[$i + 1];

                $fromId = (string) $from['node_id'];
                $toId = (string) $to['node_id'];

                if ($fromId === $toId) {
                    continue;
                }

                $meters = round($distance($from, $to), 2);

                if ($meters <= 0) {
                    continue;
                }

                $forwardEdge = [
                    'from_node_id' => $fromId,
                    'to_node_id' => $toId,
                    'way_id' => $wayId,
                    'highway' => $highway,
                    'distance_meters' => $meters,
                ];

                $reverseEdge = [
                    'from_node_id' => $toId,
                    'to_node_id' => $fromId,
                    'way_id' => $wayId,
                    'highway' => $highway,
                    'distance_meters' => $meters,
                ];

                if ($reverseOnly) {
                    $edges[] = $reverseEdge;
                } elseif ($forwardOnly) {
                    $edges[] = $forwardEdge;
                } else {
                    $edges[] = $forwardEdge;
                    $edges[] = $reverseEdge;
                }
            }
        }

        if (empty($nodes) || empty($edges)) {
            $this->error('No nodes or edges were generated.');
            return self::FAILURE;
        }

        $this->info('Generated graph data:');
        $this->line('Nodes: ' . count($nodes));
        $this->line('Edges: ' . count($edges));

        try {
            DB::transaction(function () use ($nodes, $edges) {
                DB::table('road_edges')->delete();
                DB::table('road_nodes')->delete();

                $now = now();

                foreach (array_chunk(array_values($nodes), 1000) as $chunk) {
                    foreach ($chunk as &$node) {
                        $node['created_at'] = $now;
                        $node['updated_at'] = $now;
                    }
                    unset($node);

                    DB::table('road_nodes')->insert($chunk);
                }

                foreach (array_chunk($edges, 1000) as $chunk) {
                    foreach ($chunk as &$edge) {
                        $edge['created_at'] = $now;
                        $edge['updated_at'] = $now;
                    }
                    unset($edge);

                    DB::table('road_edges')->insert($chunk);
                }
            });
        } catch (\Throwable $e) {
            $this->error('Import failed: ' . $e->getMessage());
            return self::FAILURE;
        }

        $this->info('Yerevan road graph imported successfully.');

        return self::SUCCESS;
    }
}
