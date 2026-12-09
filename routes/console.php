<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Server e cron thakle (* * * * * php artisan schedule:run) queue eikhan theke-o chalbe.
// Cron na thakleo RunDueQueueJobs middleware queue chalay, tai eta optional.
\Illuminate\Support\Facades\Schedule::command('queue:work --stop-when-empty --max-time=50 --tries=3')
    ->everyMinute()->withoutOverlapping();
