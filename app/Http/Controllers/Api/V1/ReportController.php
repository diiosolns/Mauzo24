<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Reports\RendersReports;
use App\Models\Reports\ReportExport;
use App\Models\User;
use App\Reports\Report;
use App\Reports\ReportContext;
use App\Reports\ReportRegistry;
use App\Reports\ReportRunner;
use App\Services\Reports\ReportExportService;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Phase 9 — the Phase 7 reports as JSON (same runner, filters, totals and KPIs as the screens and
 * exports), plus Excel / PDF / CSV exports and their status / download.
 */
class ReportController extends Controller
{
    use Concerns, RendersReports;

    public function __construct(private ReportRegistry $registry) {}

    public function index(Request $request)
    {
        $bid = $this->businessId();
        $rows = collect($this->registry->all())->filter(fn (Report $r) => $r->scope === 'business' && $r->allowedFor($request->user(), $bid))
            ->map(fn (Report $r) => ['key' => $r->key, 'title' => __($r->title), 'group' => $r->group, 'description' => __($r->description),
                'filters' => $r->filters, 'default_period' => $r->defaultPeriod, 'url' => route('api.reports.show', $r->key)])->values();

        return ApiResponse::item($rows);
    }

    public function show(Request $request, string $key, ReportRunner $runner)
    {
        $bid = $this->businessId();
        $report = $this->report($request, $key, $bid);
        $ctx = ReportContext::fromRequest($request, $report, $request->user(), $bid);
        $columns = collect($report->columns($ctx))->map(fn ($c) => ['key' => $c->key, 'label' => __($c->label), 'type' => $c->type, 'total' => $c->total, 'sortable' => $c->sortable])->values();
        if ($report->requires && ! $ctx->filter($report->requires)) {
            return ApiResponse::error('filter_required', __('Choose a :v1.', ['v1' => __($report->requires)]), 422, ['required_filter' => $report->requires, 'options' => $report->options($ctx)]);
        }
        $per = in_array((int) $request->query('per_page'), [25, 50, 100], true) ? (int) $request->query('per_page') : 25;
        $page = $runner->page($report, $ctx, max(1, (int) $request->query('page', 1)), $per);
        $page->withPath(url()->current())->appends($ctx->query(['per_page' => $per]));
        $payload = $page->toArray();

        return response()->json($payload + ['meta' => [
            'report' => ['key' => $report->key, 'title' => __($report->title), 'note' => $report->note ? __($report->note) : null],
            'columns' => $columns,
            'totals' => $runner->totals($report, $ctx),
            'kpis' => collect($report->summary($ctx))->map(fn ($k) => ['label' => __($k['label'] ?? ''), 'hint' => isset($k['hint']) ? __($k['hint']) : null] + $k)->values(),
            'chart' => $report->chart($ctx),
            'filters' => $ctx->query(),
            'description' => $report->describe($ctx),
            'currency' => $ctx->currency(),
        ]]);
    }

    public function export(Request $request, string $key, ReportExportService $service)
    {
        $bid = $this->businessId();
        $report = $this->report($request, $key, $bid);
        $data = $request->validate(['format' => ['required', Rule::in(array_keys(config('reports.exports.formats')))]]);
        if (! $service->canExport($report, $request->user(), $bid)) {
            return ApiResponse::error('forbidden', __('You are not allowed to export this report.'), 403);
        }
        $export = $this->domain(fn () => $service->request($report, ReportContext::fromRequest($request, $report, $request->user(), $bid), $data['format'], $request->user()));

        return ApiResponse::item($this->exportRow($export), $export->status === 'completed' ? 201 : 202);
    }

    public function exportStatus(Request $request, string $uuid)
    {
        $e = ReportExport::where('scope', 'business')->where('businessid', $this->businessId())->where('uuid', $uuid)->firstOrFail();
        abort_unless($e->user_id === $request->user()->id || $this->canSeeAllExports($e, $request->user()), 404);

        return ApiResponse::item($this->exportRow($e));
    }

    public function download(Request $request, string $uuid)
    {
        $e = ReportExport::where('scope', 'business')->where('businessid', $this->businessId())->where('uuid', $uuid)->firstOrFail();

        return $this->streamExport($e, $request->user());
    }

    protected function canSeeAllExports(ReportExport $export, User $user): bool
    {
        // Same rule as the web export history.
        return $export->scope === 'business' && $export->businessid === $this->businessId()
            && app(\App\Services\Rbac\BusinessAuthorizer::class)->has($user, 'settings.manage', $export->businessid);
    }

    private function report(Request $request, string $key, string $bid): Report
    {
        $report = $this->registry->find($key);
        abort_if(! $report || $report->scope !== 'business', 404);
        abort_unless($report->allowedFor($request->user(), $bid), 403, __('You do not have permission for this action.'));

        return $report;
    }

    private function exportRow(ReportExport $e): array
    {
        return ['uuid' => $e->uuid, 'report_key' => $e->report_key, 'title' => __($e->report_title), 'format' => $e->format, 'status' => $e->status,
            'row_count' => $e->row_count, 'file_size' => $e->file_size, 'error' => $e->error,
            'expires_at' => optional($e->expires_at)->utc()->toIso8601ZuluString(), 'created_at' => optional($e->created_at)->utc()->toIso8601ZuluString(),
            'status_url' => route('api.reports.export.status', $e->uuid), 'download_url' => $e->isReady() ? route('api.reports.export.download', $e->uuid) : null];
    }
}
