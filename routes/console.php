<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Monthly stock reports: on the 1st of every month at 00:05, generate the
// previous month's stock report for every active tenant. The server must run
// Laravel's scheduler once a minute (one cron line):
//   * * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
Schedule::command('stock-reports:generate-monthly')
    ->monthlyOn(1, '00:05')
    ->withoutOverlapping();

// Recurring expenses: generate due expense entries every day.
Schedule::command('expenses:generate-recurring')
    ->dailyAt('00:10')
    ->withoutOverlapping();
