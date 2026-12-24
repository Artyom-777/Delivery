<?php

namespace App\Console\Commands;

use App\Services\Osm\OsmPbfReader;
use Illuminate\Console\Command;

class TestOsmPbfReader extends Command
{
    protected $signature = 'osm:test-reader';

    protected $description = 'Test the custom OSM PBF reader';

    public function handle(OsmPbfReader $reader): int
    {
        $path = storage_path('app/osm/armenia-latest.osm.pbf');

        $counts = [
            'node' => 0,
            'way' => 0,
            'relation' => 0,
        ];

        $samples = [
            'node' => null,
            'way' => null,
            'relation' => null,
        ];

        $this->info('Reading OSM PBF file...');

        foreach ($reader->read($path) as $element) {
            $type = $element['type'];

            $counts[$type]++;

            if ($samples[$type] === null) {
                $samples[$type] = $element['data'];
            }

            $total = array_sum($counts);

            if ($total % 1000000 === 0) {
                $this->line("Processed: {$total} elements");
            }
        }

        $this->newLine();

        $this->table(
            ['Element', 'Count'],
            [
                ['Nodes', number_format($counts['node'])],
                ['Ways', number_format($counts['way'])],
                ['Relations', number_format($counts['relation'])],
                ['Total', number_format(array_sum($counts))],
            ]
        );

        $this->info('Sample elements:');

        $this->info('Reader test completed successfully.');

        return self::SUCCESS;
    }
}
