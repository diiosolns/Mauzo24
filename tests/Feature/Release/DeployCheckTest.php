<?php

/*
 * Phase 10 — php artisan mauzo:deploy-check (production readiness on cPanel).
 */

use App\Console\Commands\DeployCheck;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;

function deployCheck(): array
{
    $code = Artisan::call('mauzo:deploy-check', ['--json' => true]);
    $out = json_decode(Artisan::output(), true);

    return [$code, collect($out['checks'])->keyBy('check')];
}

beforeEach(function () {
    config(['mauzo.backup.path' => sys_get_temp_dir().'/m24-deploycheck-'.bin2hex(random_bytes(3))]);
});

test('a correctly configured server passes; debug mode, Redis and a dead cron fail', function () {
    config(['app.debug' => false, 'app.env' => 'production', 'app.url' => 'https://shop.example.com', 'session.secure' => true,
        'cache.default' => 'database', 'queue.default' => 'database', 'session.driver' => 'database', 'mail.default' => 'smtp']);
    Cache::forever(DeployCheck::HEARTBEAT_KEY, now()->subMinute()->toIso8601String());
    [$code, $checks] = deployCheck();
    expect($checks->filter(fn ($c) => $c['status'] === 'FAIL')->keys()->all())->toBe([])
        ->and($code)->toBe(0)
        ->and($checks['APP_DEBUG']['status'])->toBe('OK')
        ->and($checks['Migrations']['detail'])->toContain('none pending')
        ->and($checks['Cron (scheduler)']['status'])->toBe('OK')
        ->and($checks['PHP extensions']['status'])->toBe('OK');

    config(['app.debug' => true, 'queue.default' => 'redis']);
    Cache::forever(DeployCheck::HEARTBEAT_KEY, now()->subMinutes(30)->toIso8601String());
    [$code, $checks] = deployCheck();
    expect($code)->toBe(1)
        ->and($checks['APP_DEBUG']['status'])->toBe('FAIL')
        ->and($checks['QUEUE_CONNECTION']['status'])->toBe('FAIL')
        ->and($checks['Cron (scheduler)']['status'])->toBe('FAIL');
});

test('files that must stay private are detected inside public/', function () {
    $probe = public_path('composer.json');
    expect(file_exists($probe))->toBeFalse();
    file_put_contents($probe, '{}');
    try {
        [$code, $checks] = deployCheck();
        expect($checks['Web root']['status'])->toBe('FAIL')->and($checks['Web root']['detail'])->toContain('composer.json')->and($code)->toBe(1);
    } finally {
        unlink($probe);
    }
    expect(deployCheck()[1]['Web root']['status'])->toBe('OK');
});

test('missing backups and a missing heartbeat are warnings with instructions', function () {
    Cache::forget(DeployCheck::HEARTBEAT_KEY);
    [, $checks] = deployCheck();
    expect($checks['Backups']['status'])->toBe('WARN')->and($checks['Backups']['detail'])->toContain('mauzo:backup')
        ->and($checks['Cron (scheduler)']['status'])->toBe('WARN')->and($checks['Cron (scheduler)']['detail'])->toContain('schedule:run');
});

test('the scheduler writes the heartbeat every minute', function () {
    $event = collect(app(Schedule::class)->events())->first(fn ($e) => $e->description === 'mauzo:scheduler-heartbeat');
    expect($event)->not->toBeNull()->and($event->expression)->toBe('* * * * *');
    Cache::forget(DeployCheck::HEARTBEAT_KEY);
    $event->run(app());
    expect(Cache::get(DeployCheck::HEARTBEAT_KEY))->not->toBeNull();
});
