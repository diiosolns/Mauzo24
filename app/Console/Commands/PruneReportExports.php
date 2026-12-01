<?php

namespace App\Console\Commands;

use App\Services\Reports\ReportExportService;
use Illuminate\Console\Command;

class PruneReportExports extends Command
{
    protected $signature = 'mauzo:prune-report-exports';

    protected $description = 'Delete expired report export files (the export history is kept)';

    public function handle(ReportExportService $exports): int
    {
        $n = $exports->prune();
        $this->info("Removed {$n} expired export file(s).");

        return self::SUCCESS;
    }
}
