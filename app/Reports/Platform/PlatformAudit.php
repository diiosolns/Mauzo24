<?php

namespace App\Reports\Platform;

class PlatformAudit extends LegacyPlatformReport
{
    public string $key = 'audit';

    public string $title = 'Platform audit activity';

    public string $description = 'Audit log across the platform: who did what, for which business, from where.';

    public array $permissions = ['reports.view', 'audit.view'];

    public array $filters = ['period', 'type', 'business_filter', 'employee'];

    public function describe(\App\Reports\ReportContext $c): array
    {
        $d = parent::describe($c);
        foreach (['Type' => 'Event', 'Business filter' => 'Business', 'Employee' => 'User ID'] as $from => $to) {
            if (isset($d[$from])) {
                $d[$to] = $d[$from];
                unset($d[$from]);
            }
        }

        return $d;
    }
}
