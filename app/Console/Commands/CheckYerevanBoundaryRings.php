<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class CheckYerevanBoundaryRings extends Command
{
    protected $signature = 'osm:check-yerevan-boundary-rings';

    protected $description = 'Check spatial relationship between Yerevan boundary rings';

    public function handle(): int
    {
        $path = storage_path('app/osm/yerevan-boundary.json');

        if (!is_file($path)) {
            $this->error('Boundary JSON file not found.');
            return self::FAILURE;
        }

        $data = json_decode(
            file_get_contents($path),
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        $rings = $data['rings'] ?? [];

        if (count($rings) < 2) {
            $this->error('At least two rings are required.');
            return self::FAILURE;
        }

        $mainRing = $rings[0];
        $secondRing = $rings[1];

        $insideCount = 0;
        $outsideCount = 0;

        foreach ($secondRing as $point) {
            if ($this->pointInPolygon(
                $point['longitude'],
                $point['latitude'],
                $mainRing
            )) {
                $insideCount++;
            } else {
                $outsideCount++;
            }
        }

        $this->info('Boundary ring spatial check completed.');

        $this->table(
            ['Metric', 'Value'],
            [
                ['Main ring points', count($mainRing)],
                ['Second ring points', count($secondRing)],
                ['Second ring points inside main ring', $insideCount],
                ['Second ring points outside main ring', $outsideCount],
            ]
        );

        if ($outsideCount === 0) {
            $this->info(
                'The second ring is fully inside the main ring.'
            );
        } elseif ($insideCount === 0) {
            $this->warn(
                'The second ring is outside the main ring.'
            );
        } else {
            $this->warn(
                'The second ring crosses or partially overlaps the main ring.'
            );
        }

        return self::SUCCESS;
    }

    private function pointInPolygon(
        float $longitude,
        float $latitude,
        array $polygon
    ): bool {
        $inside = false;
        $count = count($polygon);

        for ($i = 0, $j = $count - 1; $i < $count; $j = $i++) {
            $xi = $polygon[$i]['longitude'];
            $yi = $polygon[$i]['latitude'];

            $xj = $polygon[$j]['longitude'];
            $yj = $polygon[$j]['latitude'];

            $intersects = (
                (($yi > $latitude) !== ($yj > $latitude)) &&
                (
                    $longitude <
                    ($xj - $xi) * ($latitude - $yi) /
                    (($yj - $yi) ?: PHP_FLOAT_EPSILON) + $xi
                )
            );

            if ($intersects) {
                $inside = !$inside;
            }
        }

        return $inside;
    }
}
