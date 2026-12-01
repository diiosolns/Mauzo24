<?php

namespace App\Reports\Finance;

use App\Reports\BusinessReport;
use App\Reports\Column;
use App\Reports\ReportContext;
use Illuminate\Support\Facades\DB;

class ExpenseDetail extends BusinessReport
{
    public string $key = 'expense-detail';

    public string $title = 'Expense register';

    public string $group = 'finance';

    public string $description = 'Every expense with category, account and approval, subtotalled by category.';

    public array $permissions = ['reports.view', 'expenses.view'];

    public array $filters = ['period', 'category', 'status', 'account', 'search'];

    public ?string $defaultSort = 'category';

    public string $defaultDir = 'asc';

    public string $orientation = 'landscape';

    public array $searchColumns = ['e.expensename', "COALESCE(e.orderno, '')", "COALESCE(e.remarks, '')"];

    public function columns(ReportContext $c): array
    {
        return [Column::text('category', 'Category', true, "COALESCE(dd.keyword, 'Uncategorised')"), Column::date('date', 'Date', 'e.expdate'), Column::text('number', 'No.', false),
            Column::text('expense', 'Expense', true, 'e.expensename'), Column::qty('qty', 'Qty', false), Column::money('amount', 'Amount'), Column::text('account', 'Paid from', false),
            Column::text('approval', 'Approval', false), Column::text('user', 'By', false)];
    }

    public function query(ReportContext $c)
    {
        $q = $this->analytics()->expenses($c->analytics(['category' => null]))->leftJoin('dropdown as dd', 'dd.id', '=', 'e.category')
            ->leftJoin('bank_info as a', 'a.id', '=', 'e.account_id')->leftJoin('users as u', 'u.id', '=', 'e.userid')
            ->selectRaw("COALESCE(dd.keyword, 'Uncategorised') AS category, e.expdate AS date, e.orderno AS number, e.expensename AS expense, e.qnty AS qty,
                e.amount, a.accname AS account, e.approval, u.name AS user, e.remarks");
        if ($cat = $c->filter('category')) {
            $q->where('e.category', $cat);
        }
        if ($acc = $c->intFilter('account')) {
            $q->where('e.account_id', $acc);
        }
        if ($s = $c->filter('status')) {
            $q->where('e.approval', $s);
        }

        return $q;
    }

    public function map(object|array $row, ReportContext $c): array
    {
        $r = (array) $row;
        unset($r['remarks']);

        return $r;
    }

    public function subtotalBy(ReportContext $c): ?string
    {
        return ! $c->sort || $c->sort === 'category' ? 'category' : null;
    }

    public function summary(ReportContext $c): array
    {
        $runner = app(\App\Reports\ReportRunner::class);

        return [['label' => 'Total', 'value' => $runner->totals($this, $c)['amount'] ?? 0, 'type' => 'money'], ['label' => 'Entries', 'value' => $runner->count($this, $c), 'type' => 'int']];
    }

    public function options(ReportContext $c): array
    {
        return ['category' => DB::table('dropdown')->where('businessid', $c->businessid)->where('cat', 'Reason')->orderBy('keyword')->pluck('keyword', 'id')->all(),
            'status' => ['Accepted' => 'Approved', 'Pending' => 'Awaiting approval'], 'account' => $this->accountOptions($c)];
    }
}
