<?php

namespace App\Reports\Other;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;
use Illuminate\Support\Facades\DB;

class AuditLogReport extends BusinessReport
{
    public string $key = 'audit-log';

    public string $title = 'Business audit log';

    public string $group = 'other';

    public string $description = 'Who did what and when: sales, payments, voids, settings and permission changes.';

    public array $permissions = ['reports.view', 'reports.audit'];

    public array $filters = ['period', 'type', 'employee', 'search'];

    public ?string $defaultSort = 'date';

    public string $orientation = 'landscape';

    public array $searchColumns = ['a.event', "COALESCE(a.ip_address, '')", "COALESCE(a.auditable_id, '')", "COALESCE(u.name, '')"];

    public function columns(ReportContext $c): array
    {
        return [Column::datetime('date', 'Date', 'a.created_at'), Column::text('user', 'User', true, 'u.name'), Column::text('event', 'Event', true, 'a.event'),
            Column::text('subject', 'Record', false), Column::text('changes', 'Details', false), Column::text('ip', 'IP address', false)];
    }

    public function query(ReportContext $c)
    {
        $q = DB::table('audit_logs as a')->leftJoin('users as u', 'u.id', '=', 'a.user_id')
            ->where('a.businessid', $c->businessid)->whereBetween('a.created_at', [$c->from, $c->to])
            ->selectRaw('a.created_at AS date, u.name AS user, a.event, a.auditable_type, a.auditable_id, a.old_values, a.new_values, a.meta, a.ip_address AS ip');
        if ($t = $c->filter('type')) {
            $q->where('a.event', 'like', str_replace(['%', '_'], ['\\%', '\\_'], $t).'%');
        }
        if ($e = $c->intFilter('employee')) {
            $q->where('a.user_id', $e);
        }

        return $q;
    }

    public function map(object|array $row, ReportContext $c): array
    {
        $r = (array) $row;
        $new = json_decode((string) $r['new_values'], true) ?: [];
        $old = json_decode((string) $r['old_values'], true) ?: [];
        $meta = json_decode((string) $r['meta'], true) ?: [];
        $parts = [];
        foreach (array_slice($new, 0, 6, true) as $k => $v) {
            if (is_scalar($v) || $v === null) {
                $parts[] = $k.': '.(array_key_exists($k, $old) && is_scalar($old[$k]) ? $old[$k].' → ' : '').mb_strimwidth((string) $v, 0, 40, '…');
            }
        }
        if (! empty($meta['reason']) && is_string($meta['reason'])) {
            $parts[] = 'reason: '.mb_strimwidth($meta['reason'], 0, 60, '…');
        }

        return ['date' => $r['date'], 'user' => $r['user'] ?? 'System', 'event' => $r['event'],
            'subject' => $r['auditable_type'] ? class_basename($r['auditable_type']).($r['auditable_id'] ? ' #'.$r['auditable_id'] : '') : '',
            'changes' => implode(' · ', $parts), 'ip' => $r['ip']];
    }

    public function summary(ReportContext $c): array
    {
        $runner = app(\App\Reports\ReportRunner::class);
        $top = DB::table('audit_logs')->where('businessid', $c->businessid)->whereBetween('created_at', [$c->from, $c->to])
            ->groupBy('event')->selectRaw('event, COUNT(*) AS n')->orderByDesc('n')->first();

        return [['label' => 'Events', 'value' => $runner->count($this, $c), 'type' => 'int'], ['label' => 'Most frequent', 'value' => $top->event ?? '—', 'type' => 'text']];
    }

    public function options(ReportContext $c): array
    {
        $prefixes = DB::table('audit_logs')->where('businessid', $c->businessid)->distinct()->pluck('event')
            ->map(fn ($e) => explode('.', $e)[0])->unique()->sort()->values();

        return ['type' => $prefixes->mapWithKeys(fn ($p) => [$p => ucfirst(str_replace('_', ' ', $p))])->all(), 'employee' => $this->employeeOptions($c)];
    }
}
