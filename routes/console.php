<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Services\CourierAssignmentService;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(function () {
    app(CourierAssignmentService::class)
        ->assignPendingDeliveries();
})
    ->name('assign-pending-deliveries')
    ->everyMinute()
    ->withoutOverlapping();
