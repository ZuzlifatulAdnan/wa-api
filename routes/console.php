<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Release scheduled broadcasts when their time arrives.
// Requires `php artisan schedule:work` (or a system cron running schedule:run).
Schedule::command('broadcasts:dispatch-due')->everyMinute()->withoutOverlapping();
