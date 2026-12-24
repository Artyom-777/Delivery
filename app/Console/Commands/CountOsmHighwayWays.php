<?php

namespace App\Console\Commands;

use App\Services\Osm\OsmPbfReader;
use Illuminate\Console\Command;

class CountOsmHighwayWays extends Command
{
    protected $signature = 'osm:count-highway-ways';

    protected $description = 'Count OSM highway ways by highway type';

    public function handle(OsmPbfReader $reader): int
    {
        $path = storage_path('app/osm/armenia-latest.osm.pbf');

        if (! is_file($path)) {
            $this->error("OSM file not found: {$path}");

            return self::FAILURE;
        }

        $counts = [];
        $total = 0;

        $this->info('Reading OSM highway ways...');

        foreach ($reader->read($path) as $element) {
            if (($element['type'] ?? null) !== 'way') {
                continue;
            }

            $data = $element['data'] ?? [];
            $tags = $data['tags'] ?? [];

            $highway = $tags['highway'] ?? null;

            if (! is_string($highway) || $highway === '') {
                continue;
            }

            $counts[$highway] = ($counts[$highway] ?? 0) + 1;
            $total++;
        }

        ksort($counts);

        $this->newLine();
        $this->info("Total highway ways: {$total}");
        $this->table(
            ['Highway type', 'Count'],
            collect($counts)
                ->map(fn ($count, $type) => [$type, $count])
                ->values()
                ->all()
        );

        return self::SUCCESS;
    }
}
