<?php

namespace App\Reports\Other;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;
use App\Support\Legacy\TransactionTypes;
use Illuminate\Support\Facades\DB;

class EmployeeActivity extends BusinessReport
{
    public string $key = 'employee-activity';

    public string $title = 'Employee activity';

    public string $group = 'other';

    public string $description = 'What each employee recorded: sales, purchases, expenses, payments received, documents issued and logged actions.';

    public array $permissions = ['reports.view', 'users.manage'];

    public array $filters = ['period', 'search'];

    public ?string $defaultSort = 'sales_value';

    public string $orientation = 'landscape';

    public function columns(ReportContext $c): array
    {
        return [Column::text('employee', 'Employee'), Column::text('role', 'Role', false), Column::int('sales', 'Sales'), Column::money('sales_value', 'Sales value'),
            Column::int('purchases', 'Purchases'), Column::int('expenses', 'Expenses'), Column::money('expenses_value', 'Expense value'),
            Column::money('collected', 'Payments received'), Column::int('documents', 'Documents issued'), Column::int('actions', 'Logged actions'),
            Column::datetime('last_active', 'Last activity')];
    }

    private array $memo = [];

    public function rows(ReportContext $c): iterable
    {
        return $this->memo[spl_object_id($c)] ??= (function () use ($c) {
            $bid = $c->businessid;
            $range = [$c->from, $c->to];
            $void = $this->voidStatuses();
            $notVoid = fn ($q, $col) => $q->where(fn ($w) => $w->whereNull($col)->orWhereNotIn($col, $void));
            $sales = $notVoid(DB::table('transactions')->where('businessid', $bid)->whereIn('type', TransactionTypes::SALE_ALIASES)->whereBetween('transdate', $range)
                ->where(fn ($w) => $w->whereNull('category')->orWhere('category', '!=', 'Return')), 'status')
                ->groupBy('userid')->selectRaw('userid, COUNT(*) AS n, SUM(amounttotal) AS v')->get()->keyBy('userid');
            $purchases = $notVoid(DB::table('transactions')->where('businessid', $bid)->whereIn('type', TransactionTypes::PURCHASE_ALIASES)->whereBetween('transdate', $range), 'status')
                ->groupBy('userid')->selectRaw('userid, COUNT(*) AS n')->pluck('n', 'userid');
            $expenses = $notVoid(DB::table('expenses')->where('businessid', $bid)->whereBetween('expdate', $range), 'status')
                ->groupBy('userid')->selectRaw('userid, COUNT(*) AS n, SUM(amount) AS v')->get()->keyBy('userid');
            $collected = DB::table('transaction_payments')->where('businessid', $bid)->where('direction', 'in')->where('status', 'active')->where('method', '!=', 'credit_note')
                ->whereBetween('paid_at', $range)->groupBy('user_id')->selectRaw('user_id, SUM(amount) AS v')->pluck('v', 'user_id');
            $docs = DB::table('documents')->where('businessid', $bid)->whereNotNull('issued_by')->whereBetween('issued_at', $range)
                ->groupBy('issued_by')->selectRaw('issued_by, COUNT(*) AS n')->pluck('n', 'issued_by');
            $actions = DB::table('audit_logs')->where('businessid', $bid)->whereBetween('created_at', $range)
                ->groupBy('user_id')->selectRaw('user_id, COUNT(*) AS n, MAX(created_at) AS last')->get()->keyBy('user_id');
            $members = DB::table('business_user')->where('businessid', $bid)->pluck('role', 'user_id');
            $owner = DB::table('business')->where('businessid', $bid)->value('userid');
            $ids = collect([$owner])->merge($members->keys())->merge($sales->keys())->merge($expenses->keys())->merge($purchases->keys())
                ->merge($collected->keys())->merge($docs->keys())->merge($actions->keys())->filter()->unique();
            $users = DB::table('users')->whereIn('id', $ids->all())->get(['id', 'name'])->keyBy('id');

            return $ids->map(fn ($id) => [
                'employee' => $users[$id]->name ?? 'User #'.$id, 'role' => (int) $id === (int) $owner ? 'Owner' : ($members[$id] ?? '—'),
                'sales' => (int) ($sales[$id]->n ?? 0), 'sales_value' => round((float) ($sales[$id]->v ?? 0), 2), 'purchases' => (int) ($purchases[$id] ?? 0),
                'expenses' => (int) ($expenses[$id]->n ?? 0), 'expenses_value' => round((float) ($expenses[$id]->v ?? 0), 2), 'collected' => round((float) ($collected[$id] ?? 0), 2),
                'documents' => (int) ($docs[$id] ?? 0), 'actions' => (int) ($actions[$id]->n ?? 0), 'last_active' => $actions[$id]->last ?? null,
            ])->values()->all();
        })();
    }

    public function summary(ReportContext $c): array
    {
        $r = collect($this->rows($c));

        return [['label' => 'People', 'value' => $r->count(), 'type' => 'int'], ['label' => 'Active in period', 'value' => $r->filter(fn ($x) => $x['sales'] + $x['purchases'] + $x['expenses'] + $x['actions'] > 0)->count(), 'type' => 'int'],
            ['label' => 'Top seller', 'value' => $r->sortByDesc('sales_value')->first()['employee'] ?? '—', 'type' => 'text']];
    }
}
