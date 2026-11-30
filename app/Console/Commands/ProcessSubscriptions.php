<?php

namespace App\Console\Commands;

use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Console\Command;

class ProcessSubscriptions extends Command
{
    protected $signature = 'mauzo:subscriptions:process';

    protected $description = 'Expire trials, start/end grace periods, issue renewal invoices and send reminders';

    public function handle(SubscriptionService $subscriptions): int
    {
        foreach ($subscriptions->processLifecycle() as $k => $v) {
            $this->line(str_pad($k, 20).$v);
        }

        return self::SUCCESS;
    }
}
