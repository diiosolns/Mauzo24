<?php

use App\Console\Commands\DeployCheck;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

/*
| Phase 2 scheduler. On cPanel add ONE cron job:
|   * * * * * cd /home/<account>/<app> && php artisan schedule:run >> /dev/null 2>&1
*/
Schedule::command('mauzo:subscriptions:process')->dailyAt('01:15')->withoutOverlapping();
// Phase 5: recurring business expenses (rent, salaries…).
Schedule::command('mauzo:post-recurring-expenses')->dailyAt('01:30')->withoutOverlapping();
// Phase 7: reporting — scheduled e-mailed reports, export file clean-up, and the database
// queue worker for large exports (cPanel has no supervisor: the scheduler starts a short-lived
// worker every minute that exits when the queue is empty).
Schedule::command('mauzo:run-report-schedules')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('mauzo:prune-report-exports')->dailyAt('02:10')->withoutOverlapping();
// Phase 9: expired / idle API tokens, old idempotency records and sync tombstones.
Schedule::command('mauzo:api-prune')->dailyAt('02:25')->withoutOverlapping();
// Phase 10: nightly database backup to storage/app/backups (keeps MAUZO_BACKUP_KEEP sets). Files weekly.
Schedule::command('mauzo:backup')->dailyAt('02:40')->withoutOverlapping(120)->when(fn () => (bool) config('mauzo.backup.schedule', true));
Schedule::command('mauzo:backup --with-files')->weeklyOn(0, '03:10')->withoutOverlapping(120)->when(fn () => (bool) config('mauzo.backup.schedule', true));
// Phase 10: scheduler heartbeat, read by php artisan mauzo:deploy-check (proves the cron job runs).
Schedule::call(fn () => Cache::forever(DeployCheck::HEARTBEAT_KEY, now()->toIso8601String()))
    ->everyMinute()->name('mauzo:scheduler-heartbeat')->withoutOverlapping();
if (config('queue.default') === 'database') {
    Schedule::command('queue:work database --queue='.config('reports.exports.queue', 'reports').',default --stop-when-empty --max-time=55 --tries=1')
        ->everyMinute()->withoutOverlapping(5);
}
