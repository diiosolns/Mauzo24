<?php

namespace App\Reports\Platform;

class Revenue extends LegacyPlatformReport
{
    public string $key = 'revenue';

    public string $title = 'Subscription collections (revenue)';

    public string $description = 'Verified subscription payments, refunds and net revenue by plan.';

    public string $orientation = 'landscape';

    public array $permissions = ['reports.view'];

    protected array $types = ['amount' => 'money', 'refunded' => 'money', 'net' => 'money', 'date' => 'text'];
}
