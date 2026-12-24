<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use OsmPbf\Reader;
use Throwable;

class InspectYerevanOsm extends Command
{
    protected $signature = 'osm:inspect-yerevan';

    protected $description = 'Inspect Armenia OSM PBF file';

    public function handle(): int
    {
        $path = storage_path('app/osm/armenia-latest.osm.pbf');
        
        if (!is_file($path)) {
            $this->error("OSM file not found: {$path}");
            return self::FAILURE;
        }

        $stream = fopen($path, 'rb');

        if ($stream === false) {
            $this->error('Cannot open OSM file.');
            return self::FAILURE;
        }

        $counts = [
            'node' => 0,
            'way' => 0,
            'relation' => 0,
            'other' => 0,
        ];

        $blocks = 0;

        try {
            $reader = new Reader($stream);

            $header = $reader->readFileHeader();

            $this->info('OSM header successfully read.');

            while ($reader->next() !== false) {
                $batch = $reader->getElements();

                $type = $batch['type'] ?? 'other';
                $data = $batch['data'] ?? [];

                if (!isset($counts[$type])) {
                    $type = 'other';
                }

                $counts[$type] += count($data);

                $blocks++;

                unset($batch, $data);

                if ($blocks % 100 === 0) {
                    $this->line("Processed blocks: {$blocks}");
                }
            }

            $this->newLine();

            $this->info('OSM file inspection completed.');

            $this->table(
                ['Element', 'Count'],
                [
                    ['Nodes', number_format($counts['node'])],
                    ['Ways', number_format($counts['way'])],
                    ['Relations', number_format($counts['relation'])],
                    ['Other', number_format($counts['other'])],
                    ['Total blocks', number_format($blocks)],
                ]
            );

            $this->info(
                'File size: ' .
                number_format(filesize($path) / 1024 / 1024, 2) .
                ' MB'
            );

            return self::SUCCESS;

        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;

        } finally {
            fclose($stream);
        }
    }
}
