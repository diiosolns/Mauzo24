<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Models\Reports\ReportExport;
use App\Models\Reports\ReportSchedule;
use App\Models\User;
use App\Reports\Report;
use App\Reports\ReportContext;
use App\Reports\ReportRegistry;
use App\Services\Analytics\AnalyticsFilter;
use App\Services\Rbac\BusinessAuthorizer;
use App\Services\Reports\ReportScheduleService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Business reports: directory, report pages, exports, export history and scheduled e-mails. */
class ReportController extends Controller
{
    use RendersReports;

    public function __construct(private ReportRegistry $registry) {}

    private const ROUTES = ['layout' => 'layouts.business', 'show' => 'reports.show', 'export' => 'reports.export', 'history' => 'reports.history',
        'index' => 'reports.index', 'schedule' => 'reports.schedules.index'];

    /** The business the report runs for: the active one, or another the user may report on. */
    private function businessFor(Request $request): string
    {
        $bid = $this->businessId();
        $wanted = (string) $request->input('business', '');
        if ($wanted !== '' && $wanted !== $bid) {
            $allowed = AnalyticsFilter::businessesFor($request->user())->pluck('businessid');
            abort_unless($allowed->contains($wanted), 403);

            return $wanted;
        }

        return $bid;
    }

    private function report(Request $request, string $key, string $bid): Report
    {
        $report = $this->registry->find($key) ?? abort(404);
        abort_unless($report->allowedFor($request->user(), $bid), 403);

        return $report;
    }

    public function index(Request $request)
    {
        $bid = $this->businessId();

        return view('reports.index', [
            'groups' => $this->registry->grouped($request->user(), $bid),
            'recent' => ReportExport::where('businessid', $bid)->where('user_id', $request->user()->id)->latest('id')->limit(5)->get(),
            'scheduleCount' => ReportSchedule::where('businessid', $bid)->where('is_active', true)->count(),
        ]);
    }

    public function show(Request $request, string $report)
    {
        $bid = $this->businessFor($request);
        $r = $this->report($request, $report, $bid);
        $ctx = ReportContext::fromRequest($request, $r, $request->user(), $bid);
        $businesses = AnalyticsFilter::businessesFor($request->user())->filter(fn ($b) => $r->allowedFor($request->user(), $b->businessid))->values();

        return $this->renderReport($request, $r, $ctx, self::ROUTES, ['businesses' => $businesses, 'activeBusiness' => $bid]);
    }

    public function export(Request $request, string $report)
    {
        $bid = $this->businessFor($request);
        $r = $this->report($request, $report, $bid);
        $this->requirePermission('reports.export');

        return $this->requestExport($request, $r, ReportContext::fromRequest($request, $r, $request->user(), $bid), 'reports.history');
    }

    protected function canSeeAllExports(ReportExport $export, User $user): bool
    {
        return $export->scope === 'business' && $export->businessid === $this->businessId()
            && app(BusinessAuthorizer::class)->has($user, 'settings.manage', $export->businessid);
    }

    public function history(Request $request)
    {
        $bid = $this->businessId();
        $all = app(BusinessAuthorizer::class)->has($request->user(), 'settings.manage', $bid) && $request->query('who') === 'all';
        $exports = ReportExport::where('scope', 'business')->where('businessid', $bid)->when(! $all, fn ($q) => $q->where('user_id', $request->user()->id))
            ->with('user:id,name')->latest('id')->paginate(25)->withQueryString();

        return view('reports.history', ['exports' => $exports, 'all' => $all, 'canAll' => app(BusinessAuthorizer::class)->has($request->user(), 'settings.manage', $bid),
            'layout' => 'layouts.business', 'downloadRoute' => 'reports.download', 'indexRoute' => 'reports.index']);
    }

    public function download(Request $request, string $export)
    {
        $e = ReportExport::where('scope', 'business')->where('businessid', $this->businessId())->where('uuid', $export)->firstOrFail();

        return $this->streamExport($e, $request->user());
    }

    // ───────────────────────── scheduled reports ─────────────────────────

    public function schedules(Request $request)
    {
        $bid = $this->businessId();
        $allowed = collect($this->registry->all('business'))->filter(fn (Report $r) => app(ReportScheduleService::class)->allowed($request->user(), $bid, $r->key));

        return view('reports.schedules', [
            'schedules' => ReportSchedule::where('businessid', $bid)->with('user:id,name')->orderBy('report_key')->get(),
            'reports' => $allowed->mapWithKeys(fn ($r) => [$r->key => $r])->all(),
            'prefill' => ['report' => $request->query('report'), 'filters' => array_intersect_key($request->query(), array_flip(ReportContext::FILTER_KEYS)),
                'period' => $request->query('period')],
            'canManage' => app(BusinessAuthorizer::class)->has($request->user(), 'settings.manage', $bid),
        ]);
    }

    private function scheduleRules(Request $request, string $bid): array
    {
        return $request->validate([
            'report_key' => ['required', 'string', Rule::in(collect($this->registry->all('business'))->map(fn (Report $r) => $r->key)->values()->all())],
            'period' => ['required', Rule::in(array_keys(config('reports.schedules.periods')))],
            'format' => ['required', Rule::in(array_keys(config('reports.exports.formats')))],
            'frequency' => ['required', Rule::in(array_keys(config('reports.schedules.frequencies')))],
            'day_of_week' => ['nullable', 'integer', 'between:1,7'], 'day_of_month' => ['nullable', 'integer', 'between:1,28'],
            'send_time' => ['required', 'date_format:H:i'], 'recipients' => ['required', 'string', 'max:1000'],
            'filters' => ['nullable', 'array'], 'filters.*' => ['nullable', 'string', 'max:100'],
        ]);
    }

    public function storeSchedule(Request $request)
    {
        $bid = $this->businessId();
        $data = $this->scheduleRules($request, $bid);
        abort_unless(app(ReportScheduleService::class)->allowed($request->user(), $bid, $data['report_key']), 403);
        try {
            $recipients = ReportScheduleService::validRecipients($data['recipients']);
        } catch (\RuntimeException $e) {
            return back()->withInput()->withErrors(['recipients' => $e->getMessage()]);
        }
        $filters = ['period' => $data['period'], 'filters' => array_filter(array_intersect_key($data['filters'] ?? [], array_flip(ReportContext::FILTER_KEYS)), fn ($v) => $v !== null && $v !== '')];
        $s = new ReportSchedule(['businessid' => $bid, 'user_id' => $request->user()->id, 'report_key' => $data['report_key'], 'filters' => $filters, 'format' => $data['format'],
            'frequency' => $data['frequency'], 'day_of_week' => $data['frequency'] === 'weekly' ? ($data['day_of_week'] ?? 1) : null,
            'day_of_month' => $data['frequency'] === 'monthly' ? ($data['day_of_month'] ?? 1) : null, 'send_time' => $data['send_time'],
            'recipients' => implode(', ', $recipients), 'is_active' => true]);
        $s->next_run_at = $s->computeNextRun();
        $s->save();
        app(\App\Services\Audit\AuditLogger::class)->log('report.schedule_created', $s, new: $s->only(['report_key', 'frequency', 'recipients', 'format']));

        return redirect()->route('reports.schedules.index')->with('success', __('Scheduled. First e-mail: :v1.', ['v1' => $s->next_run_at->format('D d M Y H:i')]));
    }

    private function schedule(Request $request, string $id): ReportSchedule
    {
        $s = ReportSchedule::where('businessid', $this->businessId())->findOrFail($id);
        abort_unless($s->user_id === $request->user()->id || app(BusinessAuthorizer::class)->has($request->user(), 'settings.manage', $s->businessid), 403);

        return $s;
    }

    public function toggleSchedule(Request $request, string $schedule)
    {
        $s = $this->schedule($request, $schedule);
        $s->is_active = ! $s->is_active;
        if ($s->is_active) {
            $s->next_run_at = $s->computeNextRun();
            $s->last_error = null;
        }
        $s->save();

        return back()->with('success', $s->is_active ? 'Schedule resumed.' : 'Schedule paused.');
    }

    public function destroySchedule(Request $request, string $schedule)
    {
        $s = $this->schedule($request, $schedule);
        app(\App\Services\Audit\AuditLogger::class)->log('report.schedule_deleted', $s, old: $s->only(['report_key', 'frequency', 'recipients']));
        $s->delete();

        return back()->with('success', __('Schedule deleted.'));
    }

    public function runSchedule(Request $request, string $schedule)
    {
        $s = $this->schedule($request, $schedule);
        $ok = app(ReportScheduleService::class)->run($s, null, false);

        return back()->with($ok ? 'success' : 'error', $ok ? 'Sending now: the report is being generated and will be e-mailed to '.$s->recipients.'.' : ($s->fresh()->last_error ?: 'Could not run the schedule.'));
    }
}
