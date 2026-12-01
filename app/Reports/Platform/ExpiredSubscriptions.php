<?php

namespace App\Reports\Platform;

use App\Reports\Column;
use App\Reports\Report;
use App\Reports\ReportContext;
use Illuminate\Support\Facades\DB;

class ExpiredSubscriptions extends Report
{
    public string $key = 'expired';

    public string $title = 'Expired subscriptions';

    public string $group = 'platform';

    public string $scope = 'platform';

    public string $description = 'Subscriptions that ended in the period and whether the business renewed.';

    public array $permissions = ['reports.view'];

    public array $filters = ['period', 'status', 'search'];

    public ?string $defaultSort = 'ended';

    public string $orientation = 'landscape';

    public array $searchColumns = ['b.name', 's.businessid', "COALESCE(u.phone, '')"];

    public function columns(ReportContext $c): array
    {
        return [Column::datetime('ended', 'Ended', 's.ends_at'), Column::text('business', 'Business', true, 'b.name'), Column::text('owner', 'Owner', false),
            Column::text('phone', 'Owner phone', false), Column::text('plan', 'Plan', true, 'pl.name'), Column::text('status', 'Status', true, 's.status'),
            Column::text('renewed', 'Renewed', false), Column::money('amount', 'Last amount', true, 's.amount')];
    }

    public function query(ReportContext $c)
    {
        $next = DB::table('business_subscriptions')->whereNotNull('previous_subscription_id')->select('previous_subscription_id');
        $q = DB::table('business_subscriptions as s')->leftJoin('business as b', 'b.businessid', '=', 's.businessid')->leftJoin('users as u', 'u.id', '=', 'b.userid')
            ->leftJoin('subscription_plans as pl', 'pl.id', '=', 's.plan_id')
            ->whereBetween('s.ends_at', [$c->from, $c->to])->where('s.ends_at', '<=', now())
            ->selectRaw('s.ends_at AS ended, b.name AS business, u.name AS owner, u.phone, pl.name AS plan, s.status, s.amount, s.id AS sid')
            ->selectRaw('CASE WHEN s.id IN ('.$next->toSql().') THEN 1 ELSE 0 END AS renewed_flag');
        match ($c->filter('status')) {
            'renewed' => $q->whereIn('s.id', $next),
            'lost' => $q->whereNotIn('s.id', $next),
            default => null,
        };

        return $q;
    }

    public function map(object|array $row, ReportContext $c): array
    {
        $r = (array) $row;
        $r['renewed'] = $r['renewed_flag'] ? 'Yes' : 'No';
        $r['status'] = ucfirst((string) $r['status']);
        unset($r['renewed_flag'], $r['sid']);

        return $r;
    }

    public function summary(ReportContext $c): array
    {
        $runner = app(\App\Reports\ReportRunner::class);
        $total = $runner->count($this, $c);
        $renewed = (int) DB::query()->fromSub($this->query($c), 'x')->where('x.renewed_flag', 1)->count();

        return [['label' => 'Ended', 'value' => $total, 'type' => 'int'], ['label' => 'Renewed', 'value' => $renewed, 'type' => 'int'],
            ['label' => 'Not renewed', 'value' => $total - $renewed, 'type' => 'int'], ['label' => 'Renewal rate', 'value' => $total ? round($renewed / $total * 100, 1) : 0, 'type' => 'percent']];
    }

    public function options(ReportContext $c): array
    {
        return ['status' => ['renewed' => 'Renewed', 'lost' => 'Not renewed']];
    }
}
