<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Reports\RendersReports;
use App\Models\Reports\ReportExport;
use App\Models\User;
use App\Reports\Export\CsvExporter;
use App\Reports\Report;
use App\Reports\ReportContext;
use App\Reports\ReportRegistry;
use App\Services\Audit\AuditLogger;
use App\Services\Platform\PlatformAccess;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Platform reports on the shared reporting framework (directory, page, XLSX / PDF / CSV, history). */
class ReportController extends Controller
{
    use RendersReports;

    private const ROUTES = ['layout' => 'platform.layouts.app', 'show' => 'platform.reports.show', 'export' => 'platform.reports.file',
        'history' => 'platform.reports.history', 'index' => 'platform.reports.index', 'schedule' => null];

    public function __construct(private ReportRegistry $registry) {}

    private function report(Request $request, string $key): Report
    {
        $r = $this->registry->find($key, 'platform') ?? abort(404);
        abort_unless($r->allowedFor($request->user(), null), 403);

        return $r;
    }

    public function index(Request $request)
    {
        return view('reports.index', ['groups' => $this->registry->grouped($request->user(), null, 'platform'), 'platform' => true,
            'recent' => ReportExport::where('scope', 'platform')->where('user_id', $request->user()->id)->latest('id')->limit(5)->get(), 'scheduleCount' => 0]);
    }

    public function show(Request $request, string $report)
    {
        $r = $this->report($request, $report);

        return $this->renderReport($request, $r, ReportContext::fromRequest($request, $r, $request->user(), null), self::ROUTES);
    }

    /** XLSX / PDF / CSV file through the export history (same as business reports). */
    public function file(Request $request, string $report)
    {
        $r = $this->report($request, $report);

        return $this->requestExport($request, $r, ReportContext::fromRequest($request, $r, $request->user(), null), 'platform.reports.history');
    }

    /** Direct CSV stream (kept from Phase 2 for links and scripts). */
    public function export(Request $request, string $report, AuditLogger $audit): StreamedResponse
    {
        $r = $this->report($request, $report);
        $ctx = ReportContext::fromRequest($request, $r, $request->user(), null);
        $audit->log('platform.report_exported', meta: ['report' => $report, 'from' => $ctx->from->toDateString(), 'to' => $ctx->to->toDateString(), 'format' => 'csv'], businessid: '');
        $user = $request->user();

        return response()->streamDownload(function () use ($r, $ctx, $user) {
            $out = fopen('php://output', 'w');
            app(CsvExporter::class)->write($r, $ctx, $user, $out);
            fclose($out);
        }, "mauzo24-{$report}-{$ctx->from->toDateString()}-{$ctx->to->toDateString()}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function history(Request $request)
    {
        $all = $request->query('who') === 'all' && app(PlatformAccess::class)->can($request->user(), 'audit.view');
        $exports = ReportExport::where('scope', 'platform')->when(! $all, fn ($q) => $q->where('user_id', $request->user()->id))
            ->with('user:id,name')->latest('id')->paginate(25)->withQueryString();

        return view('reports.history', ['exports' => $exports, 'all' => $all, 'canAll' => app(PlatformAccess::class)->can($request->user(), 'audit.view'),
            'layout' => 'platform.layouts.app', 'downloadRoute' => 'platform.reports.download', 'indexRoute' => 'platform.reports.index']);
    }

    public function download(Request $request, string $export)
    {
        $e = ReportExport::where('scope', 'platform')->where('uuid', $export)->firstOrFail();

        return $this->streamExport($e, $request->user());
    }

    protected function canSeeAllExports(ReportExport $export, User $user): bool
    {
        return $export->scope === 'platform' && app(PlatformAccess::class)->can($user, 'audit.view');
    }
}
