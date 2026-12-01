<?php

namespace App\Services\Reports;

use App\Models\Reports\ReportSchedule;
use App\Models\User;
use App\Reports\ReportContext;
use App\Reports\ReportRegistry;
use App\Services\Rbac\BusinessAuthorizer;
use Carbon\CarbonImmutable;
use RuntimeException;

/** Periodic e-mailed reports: due schedules create a normal export (queued) that is e-mailed when ready. */
class ReportScheduleService
{
    public function __construct(private ReportRegistry $registry, private ReportExportService $exports, private BusinessAuthorizer $auth) {}

    public function allowed(User $user, string $businessid, string $reportKey): bool
    {
        $report = $this->registry->find($reportKey);

        return $report && $this->auth->has($user, 'reports.schedule', $businessid) && $this->exports->canExport($report, $user, $businessid);
    }

    /** Run every due schedule. Returns the number of exports queued. */
    public function runDue(?CarbonImmutable $now = null): int
    {
        $now ??= CarbonImmutable::now();
        $n = 0;
        ReportSchedule::where('is_active', true)->whereNotNull('next_run_at')->where('next_run_at', '<=', $now)->orderBy('id')->get()
            ->each(function (ReportSchedule $s) use ($now, &$n) {
                $this->run($s, $now) && $n++;
            });

        return $n;
    }

    public function run(ReportSchedule $s, ?CarbonImmutable $now = null, bool $advance = true): bool
    {
        $now ??= CarbonImmutable::now();
        $user = User::find($s->user_id);
        $report = $this->registry->find($s->report_key);
        if ($advance) {
            $s->forceFill(['last_run_at' => $now, 'next_run_at' => $s->computeNextRun($now)])->save();
        }
        if (! $user || ! $report || ! $this->allowed($user, $s->businessid, $s->report_key)) {
            $s->forceFill(['is_active' => false, 'last_status' => 'disabled', 'last_error' => 'The owner of this schedule can no longer export this report.'])->save();

            return false;
        }
        try {
            $ctx = ReportContext::fromArray(($s->filters ?? []) + ['period' => $report->defaultPeriod], $report, $user, $s->businessid, $now);
            $export = $this->exports->request($report, $ctx, $s->format, $user, $s->id, $s->recipientList(), forceQueue: true);
            if ($export->isPending()) {
                $s->forceFill(['last_status' => 'queued', 'last_error' => null])->save();   // 'sent' / 'failed' is set when the job finishes
            }

            return true;
        } catch (\Throwable $e) {
            report($e);
            $s->forceFill(['last_status' => 'failed', 'last_error' => mb_substr($e->getMessage(), 0, 1000)])->save();

            return false;
        }
    }

    /** @param array<int, string> $recipients */
    public static function validRecipients(string $raw): array
    {
        $list = array_values(array_unique(array_filter(array_map('trim', preg_split('/[,;\s]+/', $raw) ?: []))));
        if (! $list) {
            throw new RuntimeException(__('Enter at least one e-mail address.'));
        }
        if (count($list) > (int) config('reports.schedules.max_recipients', 10)) {
            throw new RuntimeException(__('At most :v1 recipients.', ['v1' => config('reports.schedules.max_recipients')]));
        }
        foreach ($list as $e) {
            if (! filter_var($e, FILTER_VALIDATE_EMAIL)) {
                throw new RuntimeException(__('":v1" is not a valid e-mail address.', ['v1' => $e]));
            }
        }

        return $list;
    }
}
