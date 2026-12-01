<?php

namespace App\Reports\Platform;

class Registrations extends LegacyPlatformReport
{
    public string $key = 'registrations';

    public string $title = 'Registered businesses';

    public string $description = 'Businesses registered in the period with owner, status and current plan.';

    public array $filters = ['period', 'status'];

    public function options(\App\Reports\ReportContext $c): array
    {
        return ['status' => ['Active' => 'Active', 'Suspended' => 'Suspended', 'Archived' => 'Archived', 'Pending' => 'Pending']];
    }
}
