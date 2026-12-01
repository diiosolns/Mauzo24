<?php

namespace App\Services\Reports;

use App\Jobs\GenerateReportExport;
use App\Mail\ReportMail;
use App\Models\Reports\ReportExport;
use App\Models\User;
use App\Reports\Export\CsvExporter;
use App\Reports\Export\PdfExporter;
use App\Reports\Export\XlsxExporter;
use App\Reports\Report;
use App\Reports\ReportContext;
use App\Reports\ReportRegistry;
use App\Reports\ReportRunner;
use App\Services\Audit\AuditLogger;
use App\Services\Platform\PlatformAccess;
use App\Services\Rbac\BusinessAuthorizer;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Creates export records, decides between immediate and background (database
 * queue) generation, writes the protected file and e-mails scheduled reports.
 * The file is built from the same Report + ReportContext as the screen.
 */
class ReportExportService
{
    public function __construct(private ReportRegistry $registry, private ReportRunner $runner, private AuditLogger $audit) {}

    public function disk(): \Illuminate\Contracts\Filesystem\Filesystem
    {
        return Storage::disk(config('reports.exports.disk', 'local'));
    }

    /** May this user export this report for this business (or the platform)? */
    public function canExport(Report $r, User $user, ?string $businessid): bool
    {
        if (! $r->allowedFor($user, $businessid)) {
            return false;
        }

        return $r->scope === 'platform' ? app(PlatformAccess::class)->can($user, 'reports.view')
            : app(BusinessAuthorizer::class)->has($user, 'reports.export', (string) $businessid);
    }

    /**
     * @param  array<int, string>  $recipients  e-mail the file when done (scheduled reports)
     */
    public function request(Report $r, ReportContext $c, string $format, User $user, ?int $scheduleId = null, array $recipients = [], bool $forceQueue = false): ReportExport
    {
        if (! array_key_exists($format, config('reports.exports.formats'))) {
            throw new RuntimeException(__('Unknown export format.'));
        }
        if (! $this->canExport($r, $user, $c->businessid)) {
            throw new RuntimeException(__('You are not allowed to export this report.'));
        }
        // Freeze the dates: a queued or later-run export uses exactly the period shown on screen.
        $filters = array_merge($c->toArray(), ['period' => 'custom', 'period_key' => $c->period, 'recipients' => $recipients]);
        $export = ReportExport::create([
            'uuid' => (string) Str::uuid(), 'scope' => $r->scope, 'businessid' => $c->businessid, 'user_id' => $user->id, 'report_key' => $r->key,
            'report_title' => $r->title, 'format' => $format, 'filters' => $filters, 'status' => 'queued', 'schedule_id' => $scheduleId,
        ]);
        $rows = $this->runner->count($r, $c);
        if (! $forceQueue && $rows <= (int) config('reports.exports.sync_rows', 3000)) {
            GenerateReportExport::dispatchSync($export->id);
        } else {
            GenerateReportExport::dispatch($export->id)->onQueue(config('reports.exports.queue', 'reports'));
        }

        return $export->fresh();
    }

    /** Build the file (runs in the queue worker or inline). */
    public function generate(ReportExport $export): ReportExport
    {
        if (! in_array($export->status, ['queued', 'failed'], true)) {
            return $export;
        }
        $export->update(['status' => 'running', 'started_at' => now(), 'error' => null]);
        try {
            $user = User::findOrFail($export->user_id);
            app()->setLocale(\App\Support\Prefs::get($user)['locale']);   // queued exports: the requester's language
            \App\Support\TranslatedConfig::apply();
            $report = $this->registry->find($export->report_key, $export->scope) ?? throw new RuntimeException(__('Report no longer exists.'));
            if (! $this->canExport($report, $user, $export->businessid)) {
                throw new RuntimeException(__('The user is no longer allowed to export this report.'));
            }
            $ctx = ReportContext::fromArray($export->filters, $report, $user, $export->businessid);
            $dir = 'reports/'.($export->businessid ?: 'platform').'/'.now()->format('Y/m');
            $this->disk()->makeDirectory($dir);
            $relative = $dir.'/'.$export->uuid.'.'.$export->format;
            $absolute = $this->disk()->path($relative);
            $rows = match ($export->format) {
                'xlsx' => app(XlsxExporter::class)->write($report, $ctx, $user, $absolute),
                'pdf' => app(PdfExporter::class)->write($report, $ctx, $user, $absolute),
                default => (function () use ($report, $ctx, $user, $absolute) {
                    $fh = fopen($absolute, 'w');
                    try {
                        return app(CsvExporter::class)->write($report, $ctx, $user, $fh);
                    } finally {
                        fclose($fh);
                    }
                })(),
            };
            $export->update(['status' => 'completed', 'row_count' => $rows, 'file_path' => $relative, 'file_size' => filesize($absolute) ?: null,
                'completed_at' => now(), 'expires_at' => now()->addDays((int) config('reports.exports.keep_days', 7))]);
            $this->audit->log('report.exported', $export, new: ['report' => $export->report_key, 'format' => $export->format, 'rows' => $rows,
                'from' => $ctx->from->toDateString(), 'to' => $ctx->to->toDateString()], businessid: $export->businessid ?? '', userId: $user->id);
            $recipients = $export->filters['recipients'] ?? [];
            if ($recipients) {
                $this->mail($export->fresh(), $report, $ctx, $user, $recipients);
            }
        } catch (\Throwable $e) {
            report($e);
            $export->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 2000), 'completed_at' => now()]);
            if ($export->schedule_id) {
                \App\Models\Reports\ReportSchedule::whereKey($export->schedule_id)->update(['last_status' => 'failed', 'last_error' => mb_substr($e->getMessage(), 0, 1000)]);
            }
        }

        return $export->fresh();
    }

    private function mail(ReportExport $export, Report $report, ReportContext $ctx, User $user, array $recipients): void
    {
        $path = $this->disk()->path($export->file_path);
        $attach = $export->file_size && $export->file_size <= (int) config('reports.exports.mail_attach_max_kb', 8192) * 1024;
        Mail::to($recipients)->send(new ReportMail($export, $report->summary($ctx), $report->describe($ctx), $attach ? $path : null,
            \App\Reports\Export\ExportHeader::for($report, $ctx, $user)->organisation));
        if ($export->schedule_id) {
            \App\Models\Reports\ReportSchedule::whereKey($export->schedule_id)->update(['last_status' => 'sent', 'last_error' => null]);
        }
    }

    /** Delete files of expired exports (history rows are kept). */
    public function prune(): int
    {
        $n = 0;
        ReportExport::where('status', 'completed')->whereNotNull('expires_at')->where('expires_at', '<=', now())->orderBy('id')
            ->chunkById(200, function ($rows) use (&$n) {
                foreach ($rows as $e) {
                    if ($e->file_path) {
                        $this->disk()->delete($e->file_path);
                    }
                    $e->update(['status' => 'expired', 'file_path' => null]);
                    $n++;
                }
            });
        // Exports stuck in the queue for more than a day are marked failed.
        ReportExport::whereIn('status', ['queued', 'running'])->where('created_at', '<', now()->subDay())
            ->update(['status' => 'failed', 'error' => 'Not generated within 24 hours (is the queue worker / scheduler cron running?).']);

        return $n;
    }
}
