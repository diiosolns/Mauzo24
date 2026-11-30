<?php

namespace App\Console\Commands;

use App\Models\Business;
use App\Services\Subscriptions\SubscriptionService;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Console\Command;

/**
 * One-time (idempotent) Phase 2 setup on an existing installation:
 *  - seeds the default plans (never overwrites edited plans)
 *  - gives every existing business a grandfathered "Legacy" subscription
 *    (all features, no expiry) so nothing changes for current customers.
 */
class PlatformSetup extends Command
{
    protected $signature = 'mauzo:platform-setup {--no-grandfather : Only seed plans}';

    protected $description = 'Seed subscription plans and grandfather existing businesses (idempotent)';

    public function handle(SubscriptionService $subscriptions): int
    {
        $this->call('db:seed', ['--class' => SubscriptionPlanSeeder::class, '--force' => true]);

        if (! $this->option('no-grandfather')) {
            $n = 0;
            Business::orderBy('id')->each(function (Business $b) use ($subscriptions, &$n) {
                $n += $subscriptions->grandfather($b->businessid) ? 1 : 0;
            });
            $this->info("Grandfathered {$n} existing business(es) on the Legacy plan.");
        }

        return self::SUCCESS;
    }
}
