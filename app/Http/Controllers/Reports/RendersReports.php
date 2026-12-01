<?php

namespace App\Http\Controllers\Reports;

use App\Models\Reports\ReportExport;
use App\Models\User;
use App\Reports\Report;
use App\Reports\ReportContext;
use App\Reports\ReportRunner;
use App\Services\Reports\ReportExportService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Report page, export request and download — shared by business and platform reporting. */
trait RendersReports
{
    /** @param array{layout: string, show: string, export: string, history: string, index: string, schedule?: string|null} $routes */
    protected function renderReport(Request $request, Report $report, ReportContext $ctx, array $routes, array $extra = [])
    {
        $runner = app(ReportRunner::class);
        $missing = $report->requires && ! $ctx->filter($report->requires);
        $page = $missing ? null : $runner->page($report, $ctx, max(1, (int) $request->query('page', 1)), in_array((int) $request->query('per_page'), [25, 50, 100], true) ? (int) $request->query('per_page') : 25);
        if ($page) {
            $page->withPath(url()->current())->appends($ctx->query(['per_page' => $request->query('per_page')]));
        }

        return view('reports.show', $extra + [
            'report' => $report, 'ctx' => $ctx, 'routes' => $routes, 'columns' => $report->columns($ctx), 'page' => $page, 'missing' => $missing,
            'totals' => $missing ? [] : $runner->totals($report, $ctx), 'kpis' => $missing ? [] : $report->summary($ctx), 'chart' => $missing ? null : $report->chart($ctx),
            'options' => $report->options($ctx), 'description' => $report->describe($ctx), 'currency' => $ctx->currency(),
            'canExport' => app(ReportExportService::class)->canExport($report, $request->user(), $ctx->businessid),
        ]);
    }

    protected function requestExport(Request $request, Report $report, ReportContext $ctx, string $historyRoute, array $historyParams = [])
    {
        $data = $request->validate(['format' => ['required', Rule::in(array_keys(config('reports.exports.formats')))]]);
        $service = app(ReportExportService::class);
        abort_unless($service->canExport($report, $request->user(), $ctx->businessid), 403);
        try {
            $export = $service->request($report, $ctx, $data['format'], $request->user());
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }
        if ($export->status === 'completed') {
            return redirect()->route($historyRoute, $historyParams + ['ready' => $export->uuid])
                ->with('success', __(':v1 is ready (:v2 rows).', ['v1' => $report->title, 'v2' => number_format((int)$export->row_count)]));
        }
        if ($export->status === 'failed') {
            return back()->with('error', __('The export failed: :v1', ['v1' => $export->error]));
        }

        return redirect()->route($historyRoute, $historyParams)->with('success', __('The export is being prepared in the background. It will appear here when ready.'));
    }

    protected function streamExport(ReportExport $export, User $user)
    {
        abort_unless($export->user_id === $user->id || $this->canSeeAllExports($export, $user), 404);
        if ($export->status === 'expired' || ($export->expires_at && $export->expires_at->isPast())) {
            abort(410, __('This export has expired. Run the report again to export it.'));
        }
        abort_unless($export->isReady(), 404);
        $service = app(ReportExportService::class);
        abort_unless($service->disk()->exists($export->file_path), 404);
        $export->forceFill(['download_count' => $export->download_count + 1, 'downloaded_at' => now()])->save();
        $mime = ['xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'pdf' => 'application/pdf', 'csv' => 'text/csv; charset=UTF-8'][$export->format];

        return $service->disk()->download($export->file_path, $export->filename(), ['Content-Type' => $mime, 'Cache-Control' => 'private, no-store']);
    }

    abstract protected function canSeeAllExports(ReportExport $export, User $user): bool;
}
