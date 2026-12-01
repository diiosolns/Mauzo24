<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Customer;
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
        $st = app(\App\Services\Sales\CustomerStatement::class)->build($bid, $c, $from, $to);
        ['rows' => $rows, 'opening' => $opening, 'closing' => $running, 'from' => $from, 'to' => $to] = $st;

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
            fn ($made) => __('Payment of :v1 received and allocated to :v2 invoice(s).', ['v1' => number_format((float)$data['amount'],2), 'v2' => count($made)]));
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

        return back()->with('success', __('Credit terms updated for :v1.', ['v1' => $c->name]));
    }
}
