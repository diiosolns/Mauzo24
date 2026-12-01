<?php

namespace App\Reports\Platform;

class Collections extends LegacyPlatformReport
{
    public string $key = 'collections';

    public string $title = 'Payment collections';

    public string $description = 'Every subscription payment received in the period, by status and method.';

    public array $filters = ['period', 'status', 'method'];

    public string $orientation = 'landscape';

    protected array $types = ['amount' => 'money'];

    public function options(\App\Reports\ReportContext $c): array
    {
        return ['status' => ['pending' => 'Pending', 'verified' => 'Verified', 'rejected' => 'Rejected', 'failed' => 'Failed', 'refunded' => 'Refunded', 'partially_refunded' => 'Partly refunded'],
            'method' => ['mobile_money' => 'Mobile money', 'bank_transfer' => 'Bank transfer', 'cash' => 'Cash', 'card' => 'Card', 'other' => 'Other']];
    }
}
