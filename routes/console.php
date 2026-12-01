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
// Phase 7: reporting — scheduled e-mailed reports, export file clean-up, and the database
// queue worker for large exports (cPanel has no supervisor: the scheduler starts a short-lived
// worker every minute that exits when the queue is empty).
\Illuminate\Support\Facades\Schedule::command('mauzo:run-report-schedules')->everyFiveMinutes()->withoutOverlapping();
\Illuminate\Support\Facades\Schedule::command('mauzo:prune-report-exports')->dailyAt('02:10')->withoutOverlapping();
// Phase 9: expired / idle API tokens, old idempotency records and sync tombstones.
\Illuminate\Support\Facades\Schedule::command('mauzo:api-prune')->dailyAt('02:25')->withoutOverlapping();
if (config('queue.default') === 'database') {
    \Illuminate\Support\Facades\Schedule::command('queue:work database --queue='.config('reports.exports.queue', 'reports').',default --stop-when-empty --max-time=55 --tries=1')
        ->everyMinute()->withoutOverlapping(5);
}
