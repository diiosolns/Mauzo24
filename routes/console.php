<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

/*
| Phase 2 scheduler. On cPanel add ONE cron job:
|   * * * * * cd /home/<account>/<app> && php artisan schedule:run >> /dev/null 2>&1
*/
\Illuminate\Support\Facades\Schedule::command('mauzo:subscriptions:process')->dailyAt('01:15')->withoutOverlapping();
// Phase 5: recurring business expenses (rent, salaries…).
\Illuminate\Support\Facades\Schedule::command('mauzo:post-recurring-expenses')->dailyAt('01:30')->withoutOverlapping();
