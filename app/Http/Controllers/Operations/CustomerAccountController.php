<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Operations\TransactionPayment;
use App\Models\Transaction;
use App\Services\Sales\SaleService;
use App\Support\Legacy\TransactionTypes;
use App\Support\Operations\DocumentStatus;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Customers & receivables: balances, credit terms, statements, payments with allocation. */
class CustomerAccountController extends Controller
{
    use Concerns;

    public function __construct(private SaleService $sales) {}

    private function customer(string $id): Customer
    {
        return Customer::where('businessid', $this->businessId())->where('type', 'Customer')->findOrFail($id);
    }

    public function index(Request $request)
    {
        $bid = $this->businessId();
        $balances = Transaction::where('businessid', $bid)->whereIn('type', TransactionTypes::SALE_ALIASES)->where('customerid', '>', 0)
            ->where(fn ($q) => $q->whereNull('status')->orWhereNotIn('status', [DocumentStatus::PENDING, DocumentStatus::CANCELLED, DocumentStatus::REJECTED, 'Reversed', 'Void', 'Deleted']))
            ->selectRaw("customerid, SUM(amounttotal - amountpaid) AS balance,
                SUM(CASE WHEN amounttotal > amountpaid AND COALESCE(duedate, transdate) < ? AND (category IS NULL OR category <> 'Return') THEN amounttotal - amountpaid ELSE 0 END) AS overdue,
                COUNT(CASE WHEN amounttotal > amountpaid AND (category IS NULL OR category <> 'Return') THEN 1 END) AS open_invoices", [now()->startOfDay()])
            ->groupBy('customerid')->get()->keyBy('customerid');
        $customers = Customer::where('businessid', $bid)->where('type', 'Customer')
            ->when($request->query('q'), fn ($q, $t) => $q->where('name', 'like', "%$t%"))->orderBy('name')->get()
            ->map(fn ($c) => ['customer' => $c, 'balance' => round((float) ($balances[$c->id]->balance ?? 0), 2), 'overdue' => round((float) ($balances[$c->id]->overdue ?? 0), 2),
                'open' => (int) ($balances[$c->id]->open_invoices ?? 0)])
            ->when($request->query('filter') === 'owing', fn ($c) => $c->filter(fn ($r) => $r['balance'] > 0.009))
            ->sortByDesc('balance')->values();

        return view('operations.customers.index', ['rows' => $customers, 'total' => round($customers->sum('balance'), 2), 'overdue' => round($customers->sum('overdue'), 2)]);
    }

    public function statement(Request $request, string $customer)
    {
        $c = $this->customer($customer);
        $bid = $this->businessId();
        $from = CarbonImmutable::parse($request->query('from', now()->subMonths(3)->startOfMonth()->toDateString()))->startOfDay();
        $to = CarbonImmutable::parse($request->query('to', now()->toDateString()))->endOfDay();
        if ($from->gt($to)) {
            [$from, $to] = [$to->startOfDay(), $from->endOfDay()];
        }

        $docs = Transaction::where('businessid', $bid)->where('customerid', $c->id)->whereIn('type', TransactionTypes::SALE_ALIASES)
            ->where(fn ($q) => $q->whereNull('status')->orWhereNotIn('status', [DocumentStatus::PENDING, DocumentStatus::CANCELLED, DocumentStatus::REJECTED, 'Reversed', 'Void', 'Deleted']))
            ->orderBy('transdate')->orderBy('id')->get();
        $payments = TransactionPayment::where('businessid', $bid)->whereIn('transid', $docs->pluck('transid'))->where('status', 'active')->get()->groupBy('transid');

        $entries = collect();
        foreach ($docs as $d) {
            $isReturn = $d->category === DocumentStatus::RETURN;
            $date = CarbonImmutable::parse($d->transdate);
            $entries->push(['date' => $date, 'type' => $isReturn ? 'Credit note' : 'Invoice', 'ref' => $d->transid, 'debit' => $isReturn ? 0 : (float) $d->amounttotal,
                'credit' => $isReturn ? -(float) $d->amounttotal : 0, 'link' => route('ops.sales.show', $d->transid), 'due' => $d->duedate]);
            $recorded = 0.0;
            foreach ($payments[$d->transid] ?? [] as $p) {
                $recorded += (float) $p->amount;
                $entries->push(['date' => CarbonImmutable::parse($p->paid_at ?? $p->created_at), 'type' => $isReturn ? ($p->method === 'credit_note' ? 'Credit applied' : 'Refund') : ($p->method === 'credit_note' ? 'Credit note applied' : 'Payment'),
                    'ref' => $p->receipt_no.' · '.(config('operations.payment_methods')[$p->method] ?? str_replace('_', ' ', $p->method)), 'debit' => $isReturn ? (float) $p->amount : 0,
                    'credit' => $isReturn ? 0 : (float) $p->amount, 'link' => null, 'due' => null]);
            }
            // Amount paid at the time of sale on legacy / quick sales (no payment rows).
            $atSale = round(abs((float) $d->amountpaid) - $recorded, 2);
            if ($atSale > 0.009) {
                $entries->push(['date' => $date, 'type' => $isReturn ? 'Refund' : 'Paid at sale', 'ref' => $d->transid, 'debit' => $isReturn ? $atSale : 0,
                    'credit' => $isReturn ? 0 : $atSale, 'link' => null, 'due' => null]);
            }
        }
        $entries = $entries->sortBy(fn ($e) => $e['date']->format('YmdHis').($e['type'] === 'Invoice' ? '0' : '1'))->values();
        $opening = round($entries->filter(fn ($e) => $e['date']->lt($from))->sum(fn ($e) => $e['debit'] - $e['credit']), 2);
        $running = $opening;
        $rows = $entries->filter(fn ($e) => ! $e['date']->lt($from) && ! $e['date']->gt($to))->map(function ($e) use (&$running) {
            $running = round($running + $e['debit'] - $e['credit'], 2);

            return $e + ['balance' => $running];
        })->values();

        return view('operations.customers.statement', [
            'customer' => $c, 'rows' => $rows, 'opening' => $opening, 'closing' => $running, 'from' => $from, 'to' => $to,
            'open' => $this->sales->openInvoices($bid, $c->id), 'balance' => $this->sales->customerBalance($bid, $c->id),
            'accounts' => $this->accounts(), 'methods' => config('operations.payment_methods'), 'business' => $this->context()->business(),
            'print' => $request->boolean('print'),
        ]);
    }

    public function payment(Request $request, string $customer)
    {
        $c = $this->customer($customer);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'], 'method' => ['required', Rule::in(array_keys(config('operations.payment_methods')))],
            'account_id' => $this->accountRule(), 'reference' => ['nullable', 'string', 'max:100'],
            'invoices' => ['nullable', 'array'], 'invoices.*' => ['string', 'max:50'],
        ]);

        return $this->attempt(
            fn () => $this->sales->receiveCustomerPayment($this->businessId(), $c, (float) $data['amount'], $data['method'], $data['account_id'] ?? null, $data['reference'] ?? null, $data['invoices'] ?? null),
            fn ($made) => 'Payment of '.number_format((float) $data['amount'], 2).' received and allocated to '.count($made).' invoice(s).'
        );
    }

    public function terms(Request $request, string $customer)
    {
        $c = $this->customer($customer);
        $data = $request->validate([
            'credit_limit' => ['nullable', 'numeric', 'min:0'], 'discount_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'payment_terms_days' => ['nullable', 'integer', 'min:0', 'max:365'], 'tin' => ['nullable', 'string', 'max:50'], 'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $old = $c->only(array_keys($data));
        $c->update($data);
        app(\App\Services\Audit\AuditLogger::class)->log('customer.terms_updated', $c, $old, $c->only(array_keys($data)));

        return back()->with('success', 'Credit terms updated for '.$c->name.'.');
    }
}
