<?php

namespace App\Reports\Platform;

class Subscriptions extends LegacyPlatformReport
{
    public string $key = 'subscriptions';

    public string $title = 'Active and expired subscriptions';

    public string $description = 'Current subscription of every business: plan, status, end date and days left.';

    public array $filters = ['status'];

    protected array $types = ['days' => 'int'];

    public function options(\App\Reports\ReportContext $c): array
    {
        return ['status' => ['trial' => 'Trial', 'active' => 'Active', 'grace' => 'Grace', 'expired' => 'Expired', 'suspended' => 'Suspended', 'cancelled' => 'Cancelled', 'pending' => 'Pending']];
    }
}
