<?php

namespace App\Services\Platform;

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\Platform\BusinessSubscription as Sub;
use App\Models\Platform\PaymentTransaction as Payment;
use App\Models\User;
use App\Support\Platform\DateBucket;
use App\Support\Platform\Period;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Platform reports. Each report returns:
 *   ['title', 'columns' => [key => label], 'query' => Builder|null, 'rows' => iterable|null,
 *    'map' => callable(row): array, 'summary' => [label => value]]
 * The controller paginates `query` for screen and streams it for CSV.
 */
class PlatformReports
{
    public const REPORTS = [
        'registrations' => 'Business registrations',
        'revenue' => 'Subscription revenue',
        'collections' => 'Payment collections',
        'subscriptions' => 'Active & expired subscriptions',
        'user-growth' => 'User growth',
        'audit' => 'Platform audit',
    ];

    public function __construct(private PlatformMetrics $metrics) {}

    public function build(string $report, Period $p, array $filters = []): array
    {
        return match ($report) {
            'registrations' => $this->registrations($p, $filters),
            'revenue' => $this->revenue($p),
            'collections' => $this->collections($p, $filters),
            'subscriptions' => $this->subscriptions($filters),
            'user-growth' => $this->userGrowth($p),
            'audit' => $this->audit($p, $filters),
            default => abort(404),
        };
    }

    private function registrations(Period $p, array $f): array
    {
        $q = Business::with('owner')->whereBetween('created_at', [$p->from, $p->to])->orderByDesc('created_at');
        if (! empty($f['status'])) {
            $q->where('status', $f['status']);
        }
        $current = Sub::whereIn('id', $this->metrics->currentSubscriptionIds())->with('plan')->get()->keyBy('businessid');

        return [
            'title' => self::REPORTS['registrations'],
            'columns' => ['date' => 'Registered', 'businessid' => 'Business ID', 'name' => 'Business', 'owner' => 'Owner',
                'phone' => 'Owner phone', 'city' => 'City', 'status' => 'Status', 'plan' => 'Plan', 'subscription' => 'Subscription'],
            'query' => $q,
            'map' => fn (Business $b) => [
                'date' => $b->created_at?->format('Y-m-d H:i'), 'businessid' => $b->businessid, 'name' => $b->name,
                'owner' => $b->owner?->name, 'phone' => $b->owner?->phone, 'city' => $b->city, 'status' => $b->status,
                'plan' => $current->get($b->businessid)?->plan?->name, 'subscription' => $current->get($b->businessid)?->status,
            ],
            'summary' => [
                'Registrations' => (clone $q)->count(),
                'Still active' => (clone $q)->where('status', 'Active')->count(),
            ],
        ];
    }

    private function revenue(Period $p): array
    {
        $q = Payment::with(['invoice.plan', 'business'])->whereIn('status', Payment::COLLECTED)
            ->whereBetween('verified_at', [$p->from, $p->to])->orderByDesc('verified_at');

        $byPlan = (clone $q)->get()->groupBy(fn ($pay) => $pay->invoice?->plan?->name ?? 'Unallocated')
            ->map(fn ($g) => 'TZS '.number_format($g->sum(fn ($x) => $x->netAmount()), 2));
        $gross = (float) (clone $q)->sum('amount');
        $refunds = (float) DB::table('payment_refunds')->whereBetween('refunded_at', [$p->from, $p->to])->sum('amount');

        return [
            'title' => self::REPORTS['revenue'],
            'columns' => ['date' => 'Verified', 'receipt' => 'Receipt', 'business' => 'Business', 'invoice' => 'Invoice',
                'plan' => 'Plan', 'kind' => 'Type', 'method' => 'Method', 'amount' => 'Amount (TZS)', 'refunded' => 'Refunded', 'net' => 'Net'],
            'query' => $q,
            'map' => fn (Payment $x) => [
                'date' => $x->verified_at?->format('Y-m-d H:i'), 'receipt' => $x->receipt_number,
                'business' => $x->business?->name ?? $x->businessid, 'invoice' => $x->invoice?->invoice_number,
                'plan' => $x->invoice?->plan?->name, 'kind' => $x->invoice?->kind, 'method' => $x->method,
                'amount' => number_format((float) $x->amount, 2, '.', ''), 'refunded' => number_format((float) $x->refunded_amount, 2, '.', ''),
                'net' => number_format($x->netAmount(), 2, '.', ''),
            ],
            'summary' => array_merge([
                'Gross collected' => 'TZS '.number_format($gross, 2),
                'Refunds in period' => 'TZS '.number_format($refunds, 2),
                'Net revenue' => 'TZS '.number_format($gross - $refunds, 2),
            ], $byPlan->mapWithKeys(fn ($v, $k) => ["Plan: $k" => $v])->all()),
        ];
    }

    private function collections(Period $p, array $f): array
    {
        $q = Payment::with('business')->whereBetween('paid_at', [$p->from, $p->to])->orderByDesc('paid_at');
        foreach (['status', 'method'] as $k) {
            if (! empty($f[$k])) {
                $q->where($k, $f[$k]);
            }
        }
        $byStatus = (clone $q)->selectRaw('status, COUNT(*) as n, SUM(amount) as total')->groupBy('status')->get();

        return [
            'title' => self::REPORTS['collections'],
            'columns' => ['date' => 'Paid at', 'reference' => 'Reference', 'business' => 'Business', 'method' => 'Method',
                'provider' => 'Provider', 'provider_reference' => 'Provider ref', 'amount' => 'Amount (TZS)', 'status' => 'Status', 'receipt' => 'Receipt'],
            'query' => $q,
            'map' => fn (Payment $x) => [
                'date' => $x->paid_at?->format('Y-m-d H:i'), 'reference' => $x->reference, 'business' => $x->business?->name ?? $x->businessid,
                'method' => $x->method, 'provider' => $x->provider, 'provider_reference' => $x->provider_reference,
                'amount' => number_format((float) $x->amount, 2, '.', ''), 'status' => $x->status, 'receipt' => $x->receipt_number,
            ],
            'summary' => $byStatus->mapWithKeys(fn ($r) => [ucfirst(str_replace('_', ' ', $r->status)) => $r->n.' / TZS '.number_format((float) $r->total, 2)])->all(),
        ];
    }

    private function subscriptions(array $f): array
    {
        $q = Sub::with(['plan', 'business'])->whereIn('id', $this->metrics->currentSubscriptionIds())->orderBy('ends_at');
        if (! empty($f['status'])) {
            $q->where('status', $f['status']);
        }
        $counts = Sub::whereIn('id', $this->metrics->currentSubscriptionIds())->selectRaw('status, COUNT(*) as n')->groupBy('status')->pluck('n', 'status');

        return [
            'title' => self::REPORTS['subscriptions'],
            'columns' => ['business' => 'Business', 'businessid' => 'Business ID', 'plan' => 'Plan', 'cycle' => 'Cycle', 'status' => 'Status',
                'starts' => 'Started', 'ends' => 'Ends', 'grace' => 'Grace until', 'days' => 'Days left'],
            'query' => $q,
            'map' => fn (Sub $s) => [
                'business' => $s->business?->name, 'businessid' => $s->businessid, 'plan' => $s->plan?->name, 'cycle' => $s->billing_cycle ?? 'trial',
                'status' => $s->status, 'starts' => $s->starts_at?->format('Y-m-d'), 'ends' => $s->ends_at?->format('Y-m-d') ?? 'No expiry',
                'grace' => $s->grace_ends_at?->format('Y-m-d'), 'days' => $s->daysRemaining(),
            ],
            'summary' => collect($counts)->mapWithKeys(fn ($n, $st) => [ucfirst($st) => $n])->all(),
        ];
    }

    private function userGrowth(Period $p): array
    {
        $grain = $p->days() > 62 ? 'month' : 'day';
        $keys = DateBucket::keys($p->from, $p->to, $grain);
        $rows = User::whereBetween('created_at', [$p->from, $p->to])
            ->selectRaw(DateBucket::sql('created_at', $grain).' as b, role, COUNT(*) as n')->groupBy('b', 'role')->get();
        $base = User::where('created_at', '<', $p->from)->count();
        $running = $base;
        $data = [];
        foreach ($keys as $k) {
            $set = $rows->where('b', $k);
            $new = (int) $set->sum('n');
            $running += $new;
            $data[] = (object) [
                'bucket' => $k, 'new' => $new,
                'owners' => (int) $set->where('role', 'Owner')->sum('n'),
                'workers' => (int) $set->whereIn('role', ['Worker', 'Worker2'])->sum('n'),
                'cumulative' => $running,
            ];
        }

        return [
            'title' => self::REPORTS['user-growth'],
            'columns' => ['bucket' => $grain === 'month' ? 'Month' : 'Day', 'new' => 'New users', 'owners' => 'Owners', 'workers' => 'Workers', 'cumulative' => 'Total users'],
            'query' => null,
            'rows' => collect($data)->reverse()->values(),
            'map' => fn ($r) => (array) $r,
            'summary' => [
                'New users in period' => $running - $base,
                'Users at period start' => $base,
                'Users at period end' => $running,
                'Accounts without registration date (legacy)' => User::whereNull('created_at')->count(),
            ],
        ];
    }

    private function audit(Period $p, array $f): array
    {
        $q = AuditLog::query()->whereBetween('created_at', [$p->from, $p->to])->orderByDesc('id');
        if (! empty($f['event'])) {
            $q->where('event', 'like', $f['event'].'%');
        }
        if (! empty($f['businessid'])) {
            $q->where('businessid', $f['businessid']);
        }
        if (! empty($f['user_id'])) {
            $q->where('user_id', (int) $f['user_id']);
        }

        return [
            'title' => self::REPORTS['audit'],
            'columns' => ['time' => 'Time', 'event' => 'Event', 'business' => 'Business', 'user' => 'User ID', 'subject' => 'Subject', 'ip' => 'IP'],
            'query' => $q,
            'map' => fn (AuditLog $a) => [
                'time' => $a->created_at?->format('Y-m-d H:i:s'), 'event' => $a->event, 'business' => $a->businessid ?: 'platform',
                'user' => $a->user_id, 'subject' => $a->auditable_type ? class_basename($a->auditable_type).'#'.$a->auditable_id : '',
                'ip' => $a->ip_address,
            ],
            'summary' => (clone $q)->selectRaw('event, COUNT(*) as n')->groupBy('event')->orderByDesc('n')->limit(8)->pluck('n', 'event')->all(),
        ];
    }
}
