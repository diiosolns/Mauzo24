<?php

namespace App\Http\Controllers;

use App\Models\Expense;
use App\Models\Transaction;
use App\Services\Audit\AuditLogger;
use App\Support\Legacy\TransactionTypes;
use App\Support\Platform\Period;
use Illuminate\Http\Request;

/**
 * CSV exports for the current business. Needs reports.export AND the view
 * permission of the exported module (sales.view / purchases.view / expenses.view).
 */
class BusinessExportController extends Controller
{
    public const TYPES = [
        'sales' => ['label' => 'Sales', 'permission' => 'sales.view'],
        'purchases' => ['label' => 'Purchases', 'permission' => 'purchases.view'],
        'expenses' => ['label' => 'Expenses', 'permission' => 'expenses.view'],
    ];

    public function index(Request $request)
    {
        return view('exports.index', [
            'period' => Period::fromRequest($request),
            'types' => collect(self::TYPES)->filter(fn ($t) => $this->can($t['permission'])),
        ]);
    }

    public function download(Request $request, string $type, AuditLogger $audit)
    {
        abort_unless(isset(self::TYPES[$type]), 404);
        $this->requirePermission(self::TYPES[$type]['permission']);
        $period = Period::fromRequest($request);
        $bid = $this->businessId();

        [$headers, $query, $map] = match ($type) {
            'expenses' => [
                ['Order no', 'Date', 'Expense', 'Category', 'Quantity', 'Amount', 'Approval', 'Remarks'],
                Expense::forBusiness($bid)->countable()->whereBetween('expdate', [$period->from, $period->to])->orderBy('expdate'),
                fn ($e) => [$e->orderno, optional($e->expdate)->format('Y-m-d') ?? (string) $e->expdate, $e->expensename, $e->category, $e->qnty, $e->amount, $e->approval, $e->remarks],
            ],
            default => [
                ['Transaction', 'Date', 'Type', 'Customer/Supplier ID', 'Total', 'Paid', 'Payment', 'Delivery', 'Remarks'],
                Transaction::forBusiness($bid)->countable()->whereBetween('transdate', [$period->from, $period->to])
                    ->whereIn('type', $type === 'sales' ? TransactionTypes::SALE_ALIASES : TransactionTypes::PURCHASE_ALIASES)->orderBy('transdate'),
                fn ($t) => [$t->transid, (string) $t->transdate, $t->type, $t->customerid, $t->amounttotal, $t->amountpaid, $t->payment, $t->delivery, $t->remarks],
            ],
        };

        $audit->log('business.export', meta: ['type' => $type] + $period->query());
        $filename = "{$type}-{$bid}-{$period->from->toDateString()}-{$period->to->toDateString()}.csv";

        return response()->streamDownload(function () use ($headers, $query, $map) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            foreach ($query->lazy(500) as $row) {
                fputcsv($out, array_map(function ($v) {
                    $v = (string) $v;

                    return $v !== '' && in_array($v[0], ['=', '+', '-', '@'], true) && ! is_numeric($v) ? "'".$v : $v;
                }, $map($row)));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
