<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Operations\TransactionPayment;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Services\Finance\DocumentPayments;
use App\Services\Operations\BusinessSettings;
use App\Services\Sales\SaleService;
use App\Support\Legacy\TransactionTypes;
use App\Support\Operations\DocumentStatus;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** A sale document: details, payments, returns, approval, cancellation, exchange, receipt. */
class SaleDocumentController extends Controller
{
    use Concerns;

    public function __construct(private SaleService $sales) {}

    private function sale(string $transid): Transaction
    {
        $doc = Transaction::where('businessid', $this->businessId())->where('transid', $transid)->firstOrFail();
        abort_unless(TransactionTypes::normalise($doc->type) === 'sale', 404);

        return $doc;
    }

    public function show(string $transid)
    {
        $sale = $this->sale($transid);
        $bid = $this->businessId();
        $original = $sale->reference_transid ? Transaction::where('businessid', $bid)->where('transid', $sale->reference_transid)->first() : null;

        return view('operations.sales.show', [
            'sale' => $sale,
            'lines' => TransactionDetail::where('businessid', $bid)->where('transid', $sale->transid)->orderBy('id')->get(),
            'payments' => TransactionPayment::with('account', 'user')->where('businessid', $bid)->where('transid', $sale->transid)->orderBy('id')->get(),
            // Phase 6: business documents of this sale and receipts of its payments.
            'documents' => \App\Models\Documents\Document::where('businessid', $bid)->where(fn ($q) => $q->where('transid', $sale->transid)
                ->orWhere(fn ($w) => $w->where('source_type', 'sale')->where('source_id', $sale->transid)))->orderBy('id')->get(),
            'receipts' => \App\Models\Documents\PaymentAllocation::where('businessid', $bid)->where('transid', $sale->transid)->pluck('receipt_document_id', 'transaction_payment_id'),
            'related' => Transaction::where('businessid', $bid)->where(fn ($q) => $q->where('reference_transid', $sale->transid)
                ->when($sale->reference_transid, fn ($w) => $w->orWhere('transid', $sale->reference_transid)))->where('id', '!=', $sale->id)->orderBy('id')->get(),
            'original' => $original,
            'customer' => $sale->customerid ? Customer::where('businessid', $bid)->find($sale->customerid) : null,
            'products' => Product::where('businessid', $bid)->orderBy('name')->get(['id', 'name', 'selling_price', 'unitprice', 'qnty', 'cat']),
            'accounts' => $this->accounts(),
            'methods' => config('operations.payment_methods'),
            'isReturn' => $sale->category === DocumentStatus::RETURN,
            'audit' => \App\Models\AuditLog::where('businessid', $bid)->where('auditable_type', Transaction::class)->where('auditable_id', (string) $sale->id)->latest('id')->limit(10)->get(),
        ]);
    }

    public function receipt(string $transid, BusinessSettings $settings)
    {
        $sale = $this->sale($transid);

        return view('operations.sales.receipt', [
            'sale' => $sale, 'business' => $this->context()->business(),
            'lines' => TransactionDetail::where('businessid', $sale->businessid)->where('transid', $sale->transid)->orderBy('id')->get(),
            'payments' => TransactionPayment::where('businessid', $sale->businessid)->where('transid', $sale->transid)->where('status', 'active')->get(),
            'customer' => $sale->customerid ? Customer::find($sale->customerid) : null,
            'settings' => $settings->all($sale->businessid),
        ]);
    }

    public function approvals()
    {
        return view('operations.sales.approvals', [
            'pending' => Transaction::where('businessid', $this->businessId())->whereIn('type', TransactionTypes::SALE_ALIASES)
                ->where('status', DocumentStatus::PENDING)->orderBy('id')->get(),
            'customers' => Customer::where('businessid', $this->businessId())->pluck('name', 'id'),
        ]);
    }

    public function approve(Request $request, string $transid)
    {
        $sale = $this->sale($transid);

        return $this->attempt(fn () => $this->sales->approve($sale, $request->user()), __('Sale #:v1 approved; stock has been issued.', ['v1' => $transid]));
    }

    public function reject(Request $request, string $transid)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $sale = $this->sale($transid);

        return $this->attempt(fn () => $this->sales->reject($sale, $request->user(), $data['reason']), __('Sale #:v1 rejected; any payments were reversed.', ['v1' => $transid]));
    }

    public function cancel(Request $request, string $transid)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $sale = $this->sale($transid);

        return $this->attempt(fn () => $this->sales->cancel($sale, $request->user(), $data['reason']), __('Sale #:v1 cancelled; stock returned and payments reversed.', ['v1' => $transid]));
    }

    public function storeReturn(Request $request, string $transid)
    {
        $data = $request->validate([
            'qty' => ['required', 'array'], 'qty.*' => ['nullable', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'max:500'],
            'settlement' => ['required', Rule::in(['refund', 'credit'])],
            'refund_method' => ['required_if:settlement,refund', 'nullable', Rule::in(array_keys(config('operations.payment_methods')))],
            'refund_account_id' => $this->accountRule(),
            'restock' => ['nullable', 'boolean'],
        ]);
        $sale = $this->sale($transid);
        $refund = $data['settlement'] === 'refund' ? ['method' => $data['refund_method'], 'account_id' => $data['refund_account_id'] ?? null] : null;

        return $this->attempt(
            fn () => $this->sales->createReturn($sale, array_filter($data['qty'], fn ($q) => (float) $q > 0), $request->user(), $data['reason'], $refund, (bool) ($data['restock'] ?? true)),
            fn ($r) => __('Return #:v1 recorded:v2', ['v1' => $r->transid, 'v2' => ($refund?' and refunded.':' as customer credit.')]),
            fn ($r) => route('ops.sales.show', $r->transid)
        );
    }

    public function exchange(Request $request, string $transid)
    {
        $data = $request->validate([
            'qty' => ['required', 'array'], 'qty.*' => ['nullable', 'numeric', 'min:0'],
            'items' => ['required', 'array', 'min:1'], 'items.*.product_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'], 'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'pay_method' => ['nullable', Rule::in(array_keys(config('operations.payment_methods')))], 'pay_amount' => ['nullable', 'numeric', 'min:0'],
            'pay_account_id' => $this->accountRule(), 'reason' => ['required', 'string', 'max:500'],
        ]);
        $sale = $this->sale($transid);
        $extra = ! empty($data['pay_amount']) ? [['method' => $data['pay_method'] ?? 'cash', 'amount' => (float) $data['pay_amount'], 'account_id' => $data['pay_account_id'] ?? null]] : [];

        return $this->attempt(
            fn () => $this->sales->exchange($sale, array_filter($data['qty'], fn ($q) => (float) $q > 0), $data['items'], $extra, $request->user(), $data['reason']),
            fn ($r) => __('Exchange done: return #:v1, new sale #:v2.', ['v1' => $r[0]->transid, 'v2' => $r[1]->transid]),
            fn ($r) => route('ops.sales.show', $r[1]->transid)
        );
    }

    public function payment(Request $request, string $transid, DocumentPayments $payments)
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'], 'method' => ['required', Rule::in(array_keys(config('operations.payment_methods')))],
            'account_id' => $this->accountRule(), 'reference' => ['nullable', 'string', 'max:100'], 'paid_at' => ['nullable', 'date'],
        ]);
        $sale = $this->sale($transid);
        abort_if($sale->category === DocumentStatus::RETURN || ! DocumentStatus::isPosted($sale->status) && $sale->status !== DocumentStatus::PENDING, 422, __('Payments can only be recorded on active sales.'));

        return $this->attempt(function () use ($payments, $sale, $data) {
            $p = $payments->record($sale, $data);
            $sale->refresh();
            $sale->forceFill(['payment' => (float) $sale->amountpaid + 0.009 >= (float) $sale->amounttotal ? 'Paid' : 'Pending'])->save();

            return $p;
        }, fn ($p) => __('Payment :v1 of :v2 recorded.', ['v1' => $p->receipt_no, 'v2' => number_format($p->amount,2)]));
    }

    public function reversePayment(Request $request, string $payment, DocumentPayments $payments)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $row = TransactionPayment::where('businessid', $this->businessId())->findOrFail($payment);

        return $this->attempt(fn () => $payments->reverse($row, $data['reason']), __('Payment :v1 reversed.', ['v1' => $row->receipt_no]));
    }
}
