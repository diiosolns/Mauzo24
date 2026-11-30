<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Services\Audit\AuditLogger;
use App\Services\Platform\PlatformReports;
use App\Support\Platform\Period;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function __construct(private PlatformReports $reports) {}

    public function index()
    {
        return view('platform.reports.index', ['reports' => PlatformReports::REPORTS]);
    }

    public function show(Request $request, string $report)
    {
        $this->authorizeReport($request, $report);
        $period = Period::fromRequest($request);
        $result = $this->reports->build($report, $period, $request->only(['status', 'method', 'event', 'businessid', 'user_id']));
        $rows = $result['query']
            ? $result['query']->paginate(50)->withQueryString()
            : $result['rows'];

        return view('platform.reports.show', compact('report', 'period', 'result', 'rows'));
    }

    public function export(Request $request, string $report, AuditLogger $audit): StreamedResponse
    {
        $this->authorizeReport($request, $report);
        $period = Period::fromRequest($request);
        $result = $this->reports->build($report, $period, $request->only(['status', 'method', 'event', 'businessid', 'user_id']));
        $audit->log('platform.report_exported', meta: ['report' => $report] + $period->query(), businessid: '');
        $filename = "mauzo24-{$report}-{$period->from->toDateString()}-{$period->to->toDateString()}.csv";

        return response()->streamDownload(function () use ($result) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF"); // UTF-8 BOM for Excel
            fputcsv($out, array_values($result['columns']));
            $write = function ($row) use ($out, $result) {
                $mapped = ($result['map'])($row);
                fputcsv($out, array_map(fn ($k) => $this->csvSafe($mapped[$k] ?? ''), array_keys($result['columns'])));
            };
            if ($result['query']) {
                foreach ($result['query']->lazy(500) as $row) {
                    $write($row);
                }
            } else {
                foreach ($result['rows'] as $row) {
                    $write($row);
                }
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Neutralise spreadsheet formula injection (=, +, -, @ at cell start). */
    private function csvSafe(mixed $v): string
    {
        $v = (string) $v;

        return $v !== '' && in_array($v[0], ['=', '+', '-', '@'], true) && ! is_numeric($v) ? "'".$v : $v;
    }

    private function authorizeReport(Request $request, string $report): void
    {
        abort_unless(array_key_exists($report, PlatformReports::REPORTS), 404);
        if ($report === 'audit') {
            abort_unless(app(\App\Services\Platform\PlatformAccess::class)->can($request->user(), 'audit.view'), 403);
        }
    }
}
