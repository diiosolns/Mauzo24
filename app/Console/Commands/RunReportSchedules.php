<?php

namespace App\Console\Commands;

use App\Services\Reports\ReportScheduleService;
use Illuminate\Console\Command;

class RunReportSchedules extends Command
{
    protected $signature = 'mauzo:run-report-schedules';

    protected $description = 'Queue the scheduled reports that are due (they are e-mailed when generated)';

    public function handle(ReportScheduleService $schedules): int
    {
        $n = $schedules->runDue();
        $this->info("Queued {$n} scheduled report(s).");

        return self::SUCCESS;
    }
}
