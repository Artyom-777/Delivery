<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\LocalRoutingService;

class BuildRoutingIndex extends Command
{
    protected $signature = 'routing:build-index';

    protected $description = 'Build local road graph and spatial indexes';

    public function handle(LocalRoutingService $routingService): int
    {
        $this->info('Building road graph indexes...');

        $routingService->buildAndSaveIndexes(
            function (string $message) {
                $this->line($message);
            }
        );

        $this->info('Routing indexes built successfully.');

        return self::SUCCESS;
    }
}
