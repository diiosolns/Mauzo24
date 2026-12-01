<?php

namespace App\Jobs;

use App\Models\Reports\ReportExport;
use App\Services\Reports\ReportExportService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Builds one report export (database queue; inline for small exports). */
class GenerateReportExport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 900;

    public function __construct(public int $exportId) {}

    public function handle(ReportExportService $service): void
    {
        $export = ReportExport::find($this->exportId);
        if ($export) {
            $service->generate($export);
        }
    }

    public function failed(\Throwable $e): void
    {
        ReportExport::whereKey($this->exportId)->whereIn('status', ['queued', 'running'])
            ->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 2000), 'completed_at' => now()]);
    }
}
