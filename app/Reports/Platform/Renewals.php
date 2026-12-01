<?php

namespace App\Reports\Platform;

use App\Reports\Column;
use App\Reports\Report;
use App\Reports\ReportContext;
use Illuminate\Support\Facades\DB;

class Renewals extends Report
{
    public string $key = 'renewals';

    public string $title = 'Subscription renewals';

    public string $group = 'platform';

    public string $scope = 'platform';

    public string $description = 'Subscriptions that started in the period as a renewal or plan change of an earlier subscription.';

    public array $permissions = ['reports.view'];

    public array $filters = ['period', 'status', 'search'];

    public ?string $defaultSort = 'started';

    public string $orientation = 'landscape';

    public array $searchColumns = ['b.name', 's.businessid'];

    public function columns(ReportContext $c): array
    {
        return [Column::datetime('started', 'Started', 's.starts_at'), Column::text('business', 'Business', true, 'b.name'), Column::text('businessid', 'Business ID', false),
            Column::text('plan', 'Plan', true, 'pl.name'), Column::text('previous_plan', 'Previous plan', false), Column::text('change', 'Change', false),
            Column::text('cycle', 'Cycle', false), Column::money('amount', 'Amount', true, 's.amount'), Column::datetime('ends', 'Ends', 's.ends_at'), Column::text('status', 'Status', true, 's.status')];
    }

    public function query(ReportContext $c)
    {
        $q = DB::table('business_subscriptions as s')->join('business_subscriptions as prev', 'prev.id', '=', 's.previous_subscription_id')
            ->leftJoin('business as b', 'b.businessid', '=', 's.businessid')
            ->leftJoin('subscription_plans as pl', 'pl.id', '=', 's.plan_id')->leftJoin('subscription_plans as pp', 'pp.id', '=', 'prev.plan_id')
            ->whereBetween('s.starts_at', [$c->from, $c->to])
            ->selectRaw('s.starts_at AS started, b.name AS business, s.businessid, pl.name AS plan, pp.name AS previous_plan, s.plan_id, prev.plan_id AS previous_plan_id,
                s.billing_cycle AS cycle, s.amount, s.ends_at AS ends, s.status');
        match ($c->filter('status')) {
            'renewal' => $q->whereColumn('s.plan_id', 'prev.plan_id'),
            'change' => $q->whereColumn('s.plan_id', '!=', 'prev.plan_id'),
            default => null,
        };

        return $q;
    }

    public function map(object|array $row, ReportContext $c): array
    {
        $r = (array) $row;
        $r['change'] = (int) $r['plan_id'] === (int) $r['previous_plan_id'] ? 'Renewal' : 'Plan change';
        $r['status'] = ucfirst((string) $r['status']);
        unset($r['plan_id'], $r['previous_plan_id']);

        return $r;
    }

    public function summary(ReportContext $c): array
    {
        $runner = app(\App\Reports\ReportRunner::class);
        $due = DB::table('business_subscriptions')->whereBetween('ends_at', [$c->from, $c->to])->count();

        return [['label' => 'Renewals & changes', 'value' => $runner->count($this, $c), 'type' => 'int'], ['label' => 'Value', 'value' => $runner->totals($this, $c)['amount'] ?? 0, 'type' => 'money'],
            ['label' => 'Subscriptions due to end', 'value' => $due, 'type' => 'int']];
    }

    public function options(ReportContext $c): array
    {
        return ['status' => ['renewal' => 'Renewals (same plan)', 'change' => 'Plan changes']];
    }
}
