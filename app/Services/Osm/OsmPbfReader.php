<?php

namespace App\Services\Osm;

use Generator;
use OsmPbf\Reader;
use OsmProto\PrimitiveBlock;
use OsmProto\PrimitiveGroup;

class OsmPbfReader
{
    /**
     * Read every element from an OSM PBF file.
     *
     * Yields:
     * [
     *     'type' => 'node'|'way'|'relation',
     *     'data' => [...]
     * ]
     */
    public function read(string $path): Generator
    {
        if (!is_file($path) || !is_readable($path)) {
            throw new \RuntimeException("PBF file not found or unreadable: {$path}");
        }

        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new \RuntimeException("Cannot open PBF file: {$path}");
        }

        try {
            $reader = new Reader($handle);

            // Read OSMHeader.
            $reader->readFileHeader();

            $binaryReader = $reader->getReader();

            // Read every OSMData block.
            while (
                $binaryReader->getPosition()
                < $binaryReader->getEofPosition()
            ) {
                $block = $reader->readData();

                if (!$block instanceof PrimitiveBlock) {
                    continue;
                }

                $strings = $block->getStringtable()->getS();

                // IMPORTANT: process every PrimitiveGroup.
                foreach ($block->getPrimitivegroup() as $group) {

                    // Ordinary Nodes.
                    foreach ($group->getNodes() as $node) {
                        yield [
                            'type' => 'node',
                            'data' => [
                                'id' => $node->getId(),
                                'latitude' => $this->coordinate(
                                    $node->getLat(),
                                    $block->getLatOffset(),
                                    $block->getGranularity()
                                ),
                                'longitude' => $this->coordinate(
                                    $node->getLon(),
                                    $block->getLonOffset(),
                                    $block->getGranularity()
                                ),
                                'tags' => $this->decodeTags(
                                    $node->getKeys(),
                                    $node->getVals(),
                                    $strings
                                ),
                            ],
                        ];
                    }

                    // Dense Nodes.
                    $dense = $group->getDense();

                    if ($dense !== null && $dense->getId()->count() > 0) {
                        foreach (
                            $this->decodeDenseNodes($dense, $block, $strings)
                            as $node
                        ) {
                            yield [
                                'type' => 'node',
                                'data' => $node,
                            ];
                        }
                    }

                    // Ways.
                    foreach ($group->getWays() as $way) {
                        $refs = [];
                        $nodeId = 0;

                        foreach ($way->getRefs() as $delta) {
                            $nodeId += $delta;
                            $refs[] = $nodeId;
                        }

                        yield [
                            'type' => 'way',
                            'data' => [
                                'id' => $way->getId(),
                                'nodes' => $refs,
                                'tags' => $this->decodeTags(
                                    $way->getKeys(),
                                    $way->getVals(),
                                    $strings
                                ),
                            ],
                        ];
                    }

                    // Relations.
                    foreach ($group->getRelations() as $relation) {
                        $members = [];
                        $memberId = 0;

                        $memberIds = $relation->getMemids();
                        $types = $relation->getTypes();
                        $roles = $relation->getRolesSid();

                        foreach ($memberIds as $i => $delta) {
                            $memberId += $delta;

                            $memberType = match ($types[$i]) {
                                \OsmProto\Relation\MemberType::NODE => 'node',
                                \OsmProto\Relation\MemberType::WAY => 'way',
                                \OsmProto\Relation\MemberType::RELATION => 'relation',
                                default => 'unknown',
                            };

                            $members[] = [
                                'type' => $memberType,
                                'ref' => $memberId,
                                'role' => $this->stringAt(
                                    $strings,
                                    $roles[$i]
                                ),
                            ];
                        }

                        yield [
                            'type' => 'relation',
                            'data' => [
                                'id' => $relation->getId(),
                                'members' => $members,
                                'tags' => $this->decodeTags(
                                    $relation->getKeys(),
                                    $relation->getVals(),
                                    $strings
                                ),
                            ],
                        ];
                    }
                }
            }
        } finally {
            fclose($handle);
        }
    }

    /**
     * Decode regular OSM tags.
     */
    private function decodeTags(
        iterable $keys,
        iterable $values,
        iterable $strings
    ): array {
        $tags = [];

        $values = iterator_to_array((function () use ($values) {
            foreach ($values as $value) {
                yield $value;
            }
        })());

        $i = 0;

        foreach ($keys as $key) {
            if (!array_key_exists($i, $values)) {
                break;
            }

            $tags[$this->stringAt($strings, $key)] =
                $this->stringAt($strings, $values[$i]);

            $i++;
        }

        return $tags;
    }

    /**
     * Decode delta-encoded DenseNodes.
     */
    private function decodeDenseNodes(
        $dense,
        PrimitiveBlock $block,
        iterable $strings
    ): Generator {
        $ids = $dense->getId();
        $latitudes = $dense->getLat();
        $longitudes = $dense->getLon();
        $keysVals = $dense->getKeysVals();

        $id = 0;
        $latitude = 0;
        $longitude = 0;
        $tagIndex = 0;

        $tagCount = $keysVals->count();
        $nodeCount = $ids->count();

        for ($i = 0; $i < $nodeCount; $i++) {
            $id += $ids[$i];
            $latitude += $latitudes[$i];
            $longitude += $longitudes[$i];

            $tags = [];

            // Dense tags end with a zero delimiter.
            while (
                $tagIndex < $tagCount
                && $keysVals[$tagIndex] !== 0
            ) {
                if ($tagIndex + 1 >= $tagCount) {
                    break;
                }

                $key = $keysVals[$tagIndex++];
                $value = $keysVals[$tagIndex++];

                $tags[$this->stringAt($strings, $key)] =
                    $this->stringAt($strings, $value);
            }

            // Skip the zero delimiter.
            if (
                $tagIndex < $tagCount
                && $keysVals[$tagIndex] === 0
            ) {
                $tagIndex++;
            }

            yield [
                'id' => $id,
                'latitude' => $this->coordinate(
                    $latitude,
                    $block->getLatOffset(),
                    $block->getGranularity()
                ),
                'longitude' => $this->coordinate(
                    $longitude,
                    $block->getLonOffset(),
                    $block->getGranularity()
                ),
                'tags' => $tags,
            ];
        }
    }

    /**
     * Convert OSM PBF coordinate to decimal degrees.
     */
    private function coordinate(
        int|float $value,
        int|float $offset,
        int|float $granularity
    ): float {
        return ($offset + ($granularity * $value)) / 1_000_000_000;
    }

    /**
     * Safely retrieve a string-table value.
     */
    private function stringAt(iterable $strings, int $index): string
    {
        if (is_array($strings)) {
            return (string) ($strings[$index] ?? '');
        }

        return isset($strings[$index])
            ? (string) $strings[$index]
            : '';
    }
}
