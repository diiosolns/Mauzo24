<?php

namespace App\Reports\Other;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;
use Illuminate\Support\Facades\DB;

class ElectricityExpenses extends BusinessReport
{
    public string $key = 'electricity-expenses';

    public string $title = 'Electricity expenses';

    public string $group = 'other';

    public string $description = 'Electricity token purchases per meter: amount, units and cost per unit.';

    public array $permissions = ['reports.view', 'expenses.view'];

    public array $filters = ['period', 'type', 'search'];

    public ?string $defaultSort = 'date';

    public array $searchColumns = ["COALESCE(x.meter_no, '')", "COALESCE(x.token, '')"];

    public ?string $note = 'Reversed purchases are excluded.';

    public function columns(ReportContext $c): array
    {
        return [Column::datetime('date', 'Date', 'COALESCE(x.purchased_at, x.created_at)'), Column::text('meter', 'Meter', true, 'COALESCE(e.meter_name, x.meter_no)'), Column::money('amount', 'Amount'),
            Column::qty('units', 'Units (kWh)', true), new Column('per_unit', 'Cost per unit', 'money', false, false), Column::text('token', 'Token', false), Column::text('user', 'By', false)];
    }

    public function query(ReportContext $c)
    {
        $q = DB::table('electricity_expense as x')->leftJoin('electricity as e', 'e.id', '=', 'x.electricityid')->leftJoin('users as u', 'u.id', '=', 'x.userid')
            ->where('x.businessid', $c->businessid)->whereBetween(DB::raw('DATE(COALESCE(x.purchased_at, x.created_at))'), [$c->from->toDateString(), $c->to->toDateString()])
            ->where(fn ($w) => $w->whereNull('x.status')->orWhereNotIn('x.status', $this->voidStatuses()))
            ->selectRaw('COALESCE(x.purchased_at, x.created_at) AS date, COALESCE(e.meter_name, x.meter_no) AS meter_name, x.meter_no, x.amount, x.unit AS units, x.token, u.name AS user');
        if ($m = $c->intFilter('type')) {
            $q->where('x.electricityid', $m);
        }

        return $q;
    }

    public function map(object|array $row, ReportContext $c): array
    {
        $r = (array) $row;
        $r['meter'] = trim($r['meter_name'].($r['meter_no'] && $r['meter_no'] !== $r['meter_name'] ? ' ('.$r['meter_no'].')' : ''));
        $r['amount'] = (float) $r['amount'];
        $r['units'] = (float) $r['units'];
        $r['per_unit'] = $r['units'] > 0 ? round($r['amount'] / $r['units'], 2) : null;
        unset($r['meter_name'], $r['meter_no']);

        return $r;
    }

    public function summary(ReportContext $c): array
    {
        $runner = app(\App\Reports\ReportRunner::class);
        $t = $runner->totals($this, $c);

        return [['label' => 'Spent', 'value' => $t['amount'] ?? 0, 'type' => 'money'], ['label' => 'Units bought', 'value' => $t['units'] ?? 0, 'type' => 'qty'],
            ['label' => 'Average cost per unit', 'value' => ($t['units'] ?? 0) > 0 ? $t['amount'] / $t['units'] : 0, 'type' => 'money'],
            ['label' => 'Purchases', 'value' => $runner->count($this, $c), 'type' => 'int']];
    }

    public function options(ReportContext $c): array
    {
        return ['type' => DB::table('electricity')->where('businessid', $c->businessid)->orderBy('meter_name')->get(['id', 'meter_name', 'meter_no'])
            ->mapWithKeys(fn ($m) => [$m->id => trim($m->meter_name.' ('.$m->meter_no.')')])->all()];
    }
}
