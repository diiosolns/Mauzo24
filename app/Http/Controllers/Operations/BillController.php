<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Operations\GoodsReceipt;
use App\Models\Operations\TransactionPayment;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Services\Purchases\PurchaseService;
use App\Support\Legacy\TransactionTypes;
use App\Support\Operations\DocumentStatus;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Supplier invoice (legacy purchase document): payments, returns to supplier, cancellation. */
class BillController extends Controller
{
    use Concerns;

    public function __construct(private PurchaseService $purchases) {}

    private function bill(string $transid): Transaction
    {
        $doc = Transaction::where('businessid', $this->businessId())->where('transid', $transid)->firstOrFail();
        abort_unless(TransactionTypes::normalise($doc->type) === 'purchase', 404);

        return $doc;
    }

    public function show(string $transid)
    {
        $bill = $this->bill($transid);
        $bid = $this->businessId();

        return view('operations.purchases.bill', [
            'bill' => $bill, 'isReturn' => $bill->category === DocumentStatus::RETURN,
            'lines' => TransactionDetail::where('businessid', $bid)->where('transid', $bill->transid)->orderBy('id')->get(),
            'payments' => TransactionPayment::with('account', 'user')->where('businessid', $bid)->where('transid', $bill->transid)->orderBy('id')->get(),
            'related' => Transaction::where('businessid', $bid)->where(fn ($q) => $q->where('reference_transid', $bill->transid)
                ->when($bill->reference_transid, fn ($w) => $w->orWhere('transid', $bill->reference_transid)))->where('id', '!=', $bill->id)->get(),
            'supplier' => $bill->customerid ? Customer::where('businessid', $bid)->find($bill->customerid) : null,
            'grn' => GoodsReceipt::where('businessid', $bid)->where('transid', $bill->transid)->first(),
            'accounts' => $this->accounts(), 'methods' => config('operations.payment_methods'),
        ]);
    }

    public function payment(Request $request, string $transid)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'], 'method' => ['required', Rule::in(array_keys(config('operations.payment_methods')))],
            'account_id' => $this->accountRule(), 'reference' => ['nullable', 'string', 'max:100'], 'paid_at' => ['nullable', 'date'],
        ]);
        $bill = $this->bill($transid);

        return $this->attempt(fn () => $this->purchases->payBill($bill, $data), fn ($p) => __('Payment :v1 of :v2 recorded.', ['v1' => $p->receipt_no, 'v2' => number_format($p->amount,2)]));
    }

    public function storeReturn(Request $request, string $transid)
    {
        $data = $request->validate([
            'qty' => ['required', 'array'], 'qty.*' => ['nullable', 'numeric', 'min:0'], 'reason' => ['required', 'string', 'max:500'],
            'settlement' => ['required', Rule::in(['refund', 'credit'])],
            'refund_method' => ['required_if:settlement,refund', 'nullable', Rule::in(array_keys(config('operations.payment_methods')))], 'refund_account_id' => $this->accountRule(),
        ]);
        $bill = $this->bill($transid);
        $refund = $data['settlement'] === 'refund' ? ['method' => $data['refund_method'], 'account_id' => $data['refund_account_id'] ?? null] : null;

        return $this->attempt(fn () => $this->purchases->returnToSupplier($bill, array_filter($data['qty'], fn ($q) => (float) $q > 0), $request->user(), $data['reason'], $refund),
            fn ($r) => __('Debit note #:v1 recorded; stock returned to the supplier.', ['v1' => $r->transid]), fn ($r) => route('ops.bills.show', $r->transid));
    }

    public function cancel(Request $request, string $transid)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $bill = $this->bill($transid);

        return $this->attempt(fn () => $this->purchases->cancelBill($bill, $request->user(), $data['reason']), __('Supplier invoice #:v1 cancelled.', ['v1' => $transid]));
    }
}
