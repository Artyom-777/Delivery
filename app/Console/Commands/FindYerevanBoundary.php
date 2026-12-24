<?php

namespace App\Console\Commands;

use App\Services\Osm\OsmPbfReader;
use Illuminate\Console\Command;

class FindYerevanBoundary extends Command
{
    protected $signature = 'osm:inspect-yerevan-boundary';

    protected $description = 'Inspect members of Yerevan boundary relation';

    public function handle(OsmPbfReader $reader): int
    {
        $path = storage_path('app/osm/armenia-latest.osm.pbf');

        $targetId = 364087;

        $this->info("Searching for relation {$targetId}...");

        foreach ($reader->read($path) as $element) {
            if (
                $element['type'] !== 'relation' ||
                $element['data']['id'] != $targetId
            ) {
                continue;
            }

            $relation = $element['data'];

            $roleCounts = [];
            $typeCounts = [];

            foreach ($relation['members'] as $member) {
                $role = $member['role'] ?: '(empty)';
                $type = $member['type'];

                $roleCounts[$role] = ($roleCounts[$role] ?? 0) + 1;
                $typeCounts[$type] = ($typeCounts[$type] ?? 0) + 1;
            }

            $this->info('Yerevan boundary relation found.');

            $this->table(
                ['Role', 'Count'],
                array_map(
                    fn ($role, $count) => [$role, $count],
                    array_keys($roleCounts),
                    array_values($roleCounts)
                )
            );

            $this->table(
                ['Member type', 'Count'],
                array_map(
                    fn ($type, $count) => [$type, $count],
                    array_keys($typeCounts),
                    array_values($typeCounts)
                )
            );

            $this->newLine();

            $this->info('Boundary members:');

            foreach ($relation['members'] as $member) {
                $this->line(
                    $member['type'] .
                    ' | ID: ' . $member['ref'] .
                    ' | Role: ' . ($member['role'] ?: '(empty)')
                );
            }

            return self::SUCCESS;
        }

        $this->error('Yerevan relation not found.');

        return self::FAILURE;
    }
}
