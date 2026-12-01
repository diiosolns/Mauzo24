<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Operations\GoodsReceipt;
use App\Models\Operations\PurchaseOrder;
use App\Models\Operations\TransactionPayment;
use App\Models\Transaction;
use App\Services\Purchases\PurchaseService;
use App\Support\Legacy\TransactionTypes;
use App\Support\Operations\DocumentStatus;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Supplier management: profiles, purchase history, payables and payments. */
class SupplierController extends Controller
{
    use Concerns;

    public function __construct(private PurchaseService $purchases) {}

    private function supplier(string $id): Customer
    {
        return Customer::where('businessid', $this->businessId())->where('type', 'Supplier')->findOrFail($id);
    }

    private function balances()
    {
        return Transaction::where('businessid', $this->businessId())->whereIn('type', TransactionTypes::PURCHASE_ALIASES)->where('customerid', '>', 0)
            ->where(fn ($q) => $q->whereNull('status')->orWhereNotIn('status', [DocumentStatus::PENDING, DocumentStatus::CANCELLED, DocumentStatus::REJECTED, 'Reversed', 'Void', 'Deleted']))
            ->selectRaw("customerid, SUM(amounttotal - amountpaid) AS balance, SUM(CASE WHEN category IS NULL OR category <> 'Return' THEN amounttotal ELSE 0 END) AS purchased,
                SUM(CASE WHEN amounttotal > amountpaid AND COALESCE(duedate, transdate) < ? AND (category IS NULL OR category <> 'Return') THEN amounttotal - amountpaid ELSE 0 END) AS overdue", [now()->startOfDay()])
            ->groupBy('customerid')->get()->keyBy('customerid');
    }

    public function index(Request $request)
    {
        $balances = $this->balances();
        $rows = Customer::where('businessid', $this->businessId())->where('type', 'Supplier')
            ->when($request->query('q'), fn ($q, $t) => $q->where('name', 'like', "%$t%"))->orderBy('name')->get()
            ->map(fn ($s) => ['supplier' => $s, 'balance' => round((float) ($balances[$s->id]->balance ?? 0), 2),
                'purchased' => round((float) ($balances[$s->id]->purchased ?? 0), 2), 'overdue' => round((float) ($balances[$s->id]->overdue ?? 0), 2)]);

        return view('operations.suppliers.index', ['rows' => $rows]);
    }

    public function payables()
    {
        $bid = $this->businessId();
        $bills = Transaction::where('businessid', $bid)->whereIn('type', TransactionTypes::PURCHASE_ALIASES)
            ->where(fn ($q) => $q->whereNull('category')->orWhere('category', '!=', DocumentStatus::RETURN))
            ->where(fn ($q) => $q->whereNull('status')->orWhereNotIn('status', [DocumentStatus::PENDING, DocumentStatus::CANCELLED, DocumentStatus::REJECTED, 'Reversed', 'Void', 'Deleted']))
            ->whereColumn('amounttotal', '>', 'amountpaid')->orderByRaw('COALESCE(duedate, transdate)')->get();

        return view('operations.suppliers.payables', ['bills' => $bills, 'suppliers' => Customer::where('businessid', $bid)->pluck('name', 'id'),
            'total' => round($bills->sum(fn ($b) => (float) $b->amounttotal - (float) $b->amountpaid), 2)]);
    }

    public function show(string $supplier)
    {
        $s = $this->supplier($supplier);
        $bid = $this->businessId();
        $docs = Transaction::where('businessid', $bid)->where('customerid', $s->id)->whereIn('type', TransactionTypes::PURCHASE_ALIASES)->orderByDesc('transdate')->orderByDesc('id')->get();

        return view('operations.suppliers.show', [
            'supplier' => $s, 'docs' => $docs,
            'orders' => PurchaseOrder::where('businessid', $bid)->where('supplier_id', $s->id)->latest('id')->limit(25)->get(),
            'receipts' => GoodsReceipt::where('businessid', $bid)->where('supplier_id', $s->id)->latest('id')->limit(25)->get(),
            'payments' => TransactionPayment::with('account')->where('businessid', $bid)->whereIn('transid', $docs->pluck('transid'))->latest('id')->limit(50)->get(),
            'balance' => $this->purchases->supplierBalance($bid, $s->id), 'accounts' => $this->accounts(), 'methods' => config('operations.payment_methods'),
        ]);
    }

    public function update(Request $request, string $supplier)
    {
        $s = $this->supplier($supplier);
        $data = $request->validate([
            'contact_person' => ['nullable', 'string', 'max:150'], 'tin' => ['nullable', 'string', 'max:50'], 'phone' => ['nullable', 'string', 'max:20'],
            'email' => ['nullable', 'email', 'max:200'], 'location' => ['nullable', 'string', 'max:200'],
            'payment_terms_days' => ['nullable', 'integer', 'min:0', 'max:365'], 'notes' => ['nullable', 'string', 'max:1000'],
        ]);
        $old = $s->only(array_keys($data));
        $s->update($data);
        app(\App\Services\Audit\AuditLogger::class)->log('supplier.updated', $s, $old, $s->only(array_keys($data)));

        return back()->with('success', __('Supplier profile updated.'));
    }

    public function payment(Request $request, string $supplier)
    {
        $s = $this->supplier($supplier);
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'], 'method' => ['required', Rule::in(array_keys(config('operations.payment_methods')))],
            'account_id' => $this->accountRule(), 'reference' => ['nullable', 'string', 'max:100'],
        ]);

        return $this->attempt(
            fn () => $this->purchases->paySupplier($this->businessId(), $s, (float) $data['amount'], ['method' => $data['method'], 'account_id' => $data['account_id'] ?? null, 'reference' => $data['reference'] ?? null]),
            fn ($made) => __('Paid :v1 to :v2 across :v3 invoice(s).', ['v1' => number_format((float)$data['amount'],2), 'v2' => $s->name, 'v3' => count($made)]));
    }
}
