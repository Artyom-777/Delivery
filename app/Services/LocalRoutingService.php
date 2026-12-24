<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

class LocalRoutingService
{
    private array $nodes = [];

    private array $graph = [];

    private ?array $kdTree = null;

    private bool $indexesLoaded = false;

    private bool $graphLoaded = false;


    private function loadGraph(): void
    {
        if ($this->graphLoaded) {
            return;
        }

        $path = storage_path('app/routing/road_graph.cache');

        if (!is_file($path)) {
            throw new RuntimeException(
                'Road graph not found. Build indexes first.'
            );
        }

        $graph = unserialize(file_get_contents($path));

        if (!is_array($graph)) {
            throw new RuntimeException('Invalid road graph file.');
        }

        $this->graph = $graph;
        $this->graphLoaded = true;
    }

    private function loadIndexes(): void
    {
        if ($this->indexesLoaded) {
            return;
        }

        $directory = storage_path('app/routing');

        $nodesPath = $directory . '/road_nodes.cache';
        $treePath = $directory . '/kd_tree.cache';

        if (!is_file($nodesPath) || !is_file($treePath)) {
            throw new RuntimeException(
                'Routing indexes not found. Build indexes first.'
            );
        }

        $nodes = unserialize(file_get_contents($nodesPath));
        $tree = unserialize(file_get_contents($treePath));

        if (!is_array($nodes) || !is_array($tree)) {
            throw new RuntimeException('Invalid routing index files.');
        }

        $this->nodes = $nodes;
        $this->kdTree = $tree;
        $this->indexesLoaded = true;
    }

    public function buildAndSaveIndexes(?callable $progress = null): void
    {
        $progress ??= static function (string $message): void {};

        $progress('Loading road nodes...');

        $nodes = DB::table('road_nodes')
            ->select('id', 'latitude', 'longitude')
            ->orderBy('id')
            ->get();

        foreach ($nodes as $node) {
            $this->nodes[$node->id] = [
                'latitude' => (float) $node->latitude,
                'longitude' => (float) $node->longitude,
            ];
        }

        $progress('Loaded ' . count($this->nodes) . ' nodes.');

        $progress('Loading directed road edges...');

        $edges = DB::table('road_edges')
            ->select(
                'from_node_id',
                'to_node_id',
                'distance_meters'
            )
            ->orderBy('id')
            ->get();

        foreach ($edges as $edge) {
            $from = $edge->from_node_id;
            $to = $edge->to_node_id;

            if (!isset($this->nodes[$from]) || !isset($this->nodes[$to])) {
                continue;
            }

            $this->graph[$from][] = [
                'node_id' => $to,
                'distance' => (float) $edge->distance_meters,
            ];
        }

        $progress('Loaded ' . $edges->count() . ' edges.');

        $directory = storage_path('app/routing');

        if (!is_dir($directory) && !mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new RuntimeException('Could not create routing directory.');
        }

        $progress('Saving road graph...');

        $progress('Saving road nodes...');

        $nodesPath = $directory . '/road_nodes.cache';
        $nodesTemporaryPath = $nodesPath . '.tmp';

        $nodesWritten = file_put_contents(
            $nodesTemporaryPath,
            serialize($this->nodes),
            LOCK_EX
        );

        if ($nodesWritten === false || !rename($nodesTemporaryPath, $nodesPath)) {
            @unlink($nodesTemporaryPath);

            throw new RuntimeException('Could not save road nodes.');
        }

        $progress('Road nodes saved: ' . number_format($nodesWritten) . ' bytes.');

        $this->saveKdTree($directory, $progress);

        $path = $directory . '/road_graph.cache';
        $temporaryPath = $path . '.tmp';

        $written = file_put_contents(
            $temporaryPath,
            serialize($this->graph),
            LOCK_EX
        );

        if ($written === false) {
            throw new RuntimeException('Could not save road graph.');
        }

        if (!rename($temporaryPath, $path)) {
            @unlink($temporaryPath);

            throw new RuntimeException('Could not finalize road graph file.');
        }

        $progress('Road graph saved: ' . number_format($written) . ' bytes.');
        $progress('Graph contains ' . count($this->nodes) . ' nodes.');
    }

    /**
     * Build a balanced KD-Tree from road nodes.
     */
    private function buildKdTree(array $nodeIds, int $depth = 0): ?array
    {
        if (empty($nodeIds)) {
            return null;
        }

        $axis = $depth % 2;

        usort($nodeIds, function (string $a, string $b) use ($axis): int {
            $coordinateA = $axis === 0
                ? $this->nodes[$a]['latitude']
                : $this->nodes[$a]['longitude'];

            $coordinateB = $axis === 0
                ? $this->nodes[$b]['latitude']
                : $this->nodes[$b]['longitude'];

            return $coordinateA <=> $coordinateB;
        });

        $middle = intdiv(count($nodeIds), 2);

        $nodeId = $nodeIds[$middle];

        return [
            'node_id' => $nodeId,
            'axis' => $axis,
            'value' => $axis === 0
                ? $this->nodes[$nodeId]['latitude']
                : $this->nodes[$nodeId]['longitude'],
            'left' => $this->buildKdTree(
                array_slice($nodeIds, 0, $middle),
                $depth + 1
            ),
            'right' => $this->buildKdTree(
                array_slice($nodeIds, $middle + 1),
                $depth + 1
            ),
        ];
    }

    /**
     * Build and save KD-Tree index.
     */
    private function saveKdTree(string $directory, callable $progress): void
    {
        $progress('Building KD-Tree...');

        $nodeIds = array_keys($this->nodes);

        $kdTree = $this->buildKdTree($nodeIds);

        $path = $directory . '/kd_tree.cache';
        $temporaryPath = $path . '.tmp';

        $written = file_put_contents(
            $temporaryPath,
            serialize($kdTree),
            LOCK_EX
        );

        if ($written === false || !rename($temporaryPath, $path)) {
            @unlink($temporaryPath);

            throw new RuntimeException('Could not save KD-Tree.');
        }

        $progress('KD-Tree saved: ' . number_format($written) . ' bytes.');
    }

    /**
     * Find the nearest road node using KD-Tree.
     */
    public function findNearestNode(float $latitude, float $longitude): ?array
    {
        $this->loadIndexes();

        $tree = $this->kdTree;

        $best = [
            'node_id' => null,
            'distance' => INF,
        ];

        $this->searchNearestNode(
            $tree,
            $latitude,
            $longitude,
            $best
        );

        if ($best['node_id'] === null) {
            return null;
        }

        return [
            'node_id' => $best['node_id'],
            'latitude' => $this->getNodeLatitude($best['node_id']),
            'longitude' => $this->getNodeLongitude($best['node_id']),
            'distance_meters' => $best['distance'],
        ];
    }

    private function searchNearestNode(
        ?array $tree,
        float $latitude,
        float $longitude,
        array &$best
    ): void {
        if ($tree === null) {
            return;
        }

        $nodeId = $tree['node_id'];

        $nodeLatitude = $this->getNodeLatitude($nodeId);
        $nodeLongitude = $this->getNodeLongitude($nodeId);

        $distance = $this->haversineDistance(
            $latitude,
            $longitude,
            $nodeLatitude,
            $nodeLongitude
        );

        if ($distance < $best['distance']) {
            $best = [
                'node_id' => $nodeId,
                'distance' => $distance,
            ];
        }

        $axis = $tree['axis'];

        $queryValue = $axis === 0 ? $latitude : $longitude;
        $difference = $queryValue - $tree['value'];

        $nearBranch = $difference < 0
            ? $tree['left']
            : $tree['right'];

        $farBranch = $difference < 0
            ? $tree['right']
            : $tree['left'];

        $this->searchNearestNode(
            $nearBranch,
            $latitude,
            $longitude,
            $best
        );

        $axisDistance = $axis === 0
            ? abs($difference) * 111320
            : abs($difference) * 111320 * cos(deg2rad($latitude));

        if (($axisDistance * $axisDistance) < ($best['distance'] * $best['distance'])) {
            $this->searchNearestNode(
                $farBranch,
                $latitude,
                $longitude,
                $best
            );
        }
    }

    private function haversineDistance(
        float $lat1,
        float $lon1,
        float $lat2,
        float $lon2
    ): float {
        $earthRadius = 6371000;

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1))
            * cos(deg2rad($lat2))
            * sin($dLon / 2) ** 2;

        return 2 * $earthRadius * asin(sqrt($a));
    }

    private function getNodeLatitude(string $nodeId): float
    {
        return $this->nodes[$nodeId]['latitude'];
    }

    private function getNodeLongitude(string $nodeId): float
    {
        return $this->nodes[$nodeId]['longitude'];
    }

    private function findShortestPath(string $startNodeId, string $endNodeId): ?array
    {
        $this->loadGraph();

        $this->loadIndexes();
        $this->loadGraph();
        
        if (
            !isset($this->nodes[$startNodeId]) ||
            !isset($this->nodes[$endNodeId])
        ) {
            return null;
        }
        
        if ($startNodeId === $endNodeId) {
            return [
                'node_ids' => [$startNodeId],
                'distance_meters' => 0.0,
            ];
        }

        $distances = [$startNodeId => 0.0];
        $previous = [];

        $queue = new \SplPriorityQueue();
        $queue->setExtractFlags(\SplPriorityQueue::EXTR_BOTH);
        $queue->insert($startNodeId, 0);

        while (!$queue->isEmpty()) {
            $current = $queue->extract();

            $currentNodeId = $current['data'];
            $currentDistance = -$current['priority'];

            if ($currentDistance > ($distances[$currentNodeId] ?? INF)) {
                continue;
            }

            if ($currentNodeId === $endNodeId) {
                break;
            }

            foreach ($this->graph[$currentNodeId] ?? [] as $edge) {
                $neighborId = $edge['node_id'];
                $newDistance = $currentDistance + $edge['distance'];

                if ($newDistance < ($distances[$neighborId] ?? INF)) {
                    $distances[$neighborId] = $newDistance;
                    $previous[$neighborId] = $currentNodeId;

                    $queue->insert($neighborId, -$newDistance);
                }
            }
        }

        if (!isset($distances[$endNodeId])) {
            return null;
        }

        $path = [];
        $currentNodeId = $endNodeId;

        while (true) {
            $path[] = $currentNodeId;

            if ($currentNodeId === $startNodeId) {
                break;
            }

            if (!isset($previous[$currentNodeId])) {
                return null;
            }

            $currentNodeId = $previous[$currentNodeId];
        }

        return [
            'node_ids' => array_reverse($path),
            'distance_meters' => $distances[$endNodeId],
        ];
    }

    private function buildCoordinates(array $nodeIds): array
    {
        $this->loadIndexes();

        $coordinates = [];

        foreach ($nodeIds as $nodeId) {
            if (!isset($this->nodes[$nodeId])) {
                continue;
            }

            $coordinates[] = [
                'latitude' => $this->nodes[$nodeId]['latitude'],
                'longitude' => $this->nodes[$nodeId]['longitude'],
            ];
        }

        return $coordinates;
    }

    public function getDrivingRoute(
        float $originLat,
        float $originLon,
        float $destinationLat,
        float $destinationLon
    ): ?array {
        $this->loadIndexes();
    
        // Find nearest road nodes.
        $start = $this->findNearestNode($originLat, $originLon);
    
        $end = $this->findNearestNode($destinationLat, $destinationLon);
    
        if (!$start || !$end) {
            return null;
        }
    
        // Find shortest road path.
        $route = $this->findShortestPath(
            $start['node_id'],
            $end['node_id']
        );
    
        if (!$route) {
            return null;
        }
    
        // Convert node IDs into map coordinates.
        $coordinates = $this->buildCoordinates(
            $route['node_ids']
        );

        // Add the real origin GPS coordinates.
        array_unshift($coordinates, [
            'latitude' => $originLat,
            'longitude' => $originLon,
        ]);

        // Add the real destination GPS coordinates.
        $coordinates[] = [
            'latitude' => $destinationLat,
            'longitude' => $destinationLon,
        ];
    
        $distanceMeters =
        $start['distance_meters']
        + $route['distance_meters']
        + $end['distance_meters'];
    
        return [
                'distance_meters' => round($distanceMeters, 2),
                'distance_km' => round($distanceMeters / 1000, 2),
                'duration_seconds' => null,
                'duration_minutes' => null,
                'coordinates' => $coordinates,
            ];
    }

}
