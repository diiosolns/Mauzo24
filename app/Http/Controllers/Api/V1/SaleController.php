<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\PaymentRequest;
use App\Http\Requests\Api\SaleRequest;
use App\Http\Resources\Api\SaleResource;
use App\Models\Operations\TransactionPayment;
use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Services\Audit\AuditLogger;
use App\Services\Finance\DocumentPayments;
use App\Services\Sales\SaleService;
use App\Support\Api\ApiResponse;
use App\Support\Api\ListQuery;
use App\Support\Legacy\TransactionTypes;
use App\Support\Operations\DocumentStatus;
use App\Support\Platform\Period;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Phase 9 — sales (POS and invoices). Creation goes through SaleService exactly like the POS:
 * prices, discounts, tax, stock availability, credit limits and approval rules are enforced on
 * the server, whatever the device sends.
 */
class SaleController extends Controller
{
    use Concerns;

    public function __construct(private SaleService $sales, private AuditLogger $audit) {}

    public function index(Request $request)
    {
        $q = $this->headers($request, TransactionTypes::SALE_ALIASES);

        return ApiResponse::list(ListQuery::paginate($request, $q), SaleResource::class);
    }

    public function show(string $transid)
    {
        return ApiResponse::item(new SaleResource($this->load($this->find($transid, TransactionTypes::SALE_ALIASES))));
    }

    public function store(SaleRequest $request)
    {
        $data = $request->validated();
        $data['remarks'] = trim(($data['remarks'] ?? '').(! empty($data['client_reference']) ? ' [app ref '.$data['client_reference'].']' : ''));
        $sale = $this->domain(fn () => $this->sales->create($this->businessId(), $data + ['source' => 'api'], $request->user()));
        $this->audit->log('api.sale_created', $sale, new: $sale->only(['transid', 'amounttotal', 'amountpaid', 'status']),
            meta: ['client_created_at' => $data['client_created_at'] ?? null, 'client_reference' => $data['client_reference'] ?? null, 'idempotency_key' => $request->header('Idempotency-Key')]);

        return $this->created(new SaleResource($this->load($sale->fresh())), [
            'held_for_approval' => $sale->status === 'Pending',
            'receipt_url' => route('ops.sales.receipt', $sale->transid),
        ]);
    }

    public function pay(PaymentRequest $request, string $transid, DocumentPayments $payments)
    {
        $sale = $this->find($transid, TransactionTypes::SALE_ALIASES);
        if ($sale->category === DocumentStatus::RETURN || (! DocumentStatus::isPosted($sale->status) && $sale->status !== DocumentStatus::PENDING)) {
            return ApiResponse::error('invalid_state', __('Payments can only be recorded on active sales.'), 422);
        }
        $this->domain(function () use ($payments, $sale, $request) {
            $payments->record($sale, $request->safe()->only(['amount', 'method', 'account_id', 'reference', 'paid_at']));
            $sale->refresh();
            $sale->forceFill(['payment' => (float) $sale->amountpaid + 0.009 >= (float) $sale->amounttotal ? 'Paid' : 'Pending'])->save();
        });

        return $this->created(new SaleResource($this->load($sale->fresh())));
    }

    public function cancel(Request $request, string $transid)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:3', 'max:500']]);
        $sale = $this->find($transid, TransactionTypes::SALE_ALIASES);
        $this->domain(fn () => $this->sales->cancel($sale, $request->user(), $data['reason']));

        return ApiResponse::item(new SaleResource($this->load($sale->fresh())));
    }

    public function returnItems(Request $request, string $transid)
    {
        $data = $request->validate([
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.line_id' => ['required', 'integer'],
            'lines.*.qty' => ['required', 'numeric', 'gt:0'],
            'reason' => ['required', 'string', 'min:3', 'max:500'],
            'settlement' => ['required', Rule::in(['refund', 'credit'])],
            'refund_method' => ['required_if:settlement,refund', 'nullable', Rule::in(array_keys(config('operations.payment_methods')))],
            'refund_account_id' => ['nullable', 'integer', Rule::exists('bank_info', 'id')->where('businessid', $this->businessId())],
            'restock' => ['nullable', 'boolean'],
        ]);
        $sale = $this->find($transid, TransactionTypes::SALE_ALIASES);
        $qty = collect($data['lines'])->mapWithKeys(fn ($l) => [(int) $l['line_id'] => (float) $l['qty']])->all();
        $refund = $data['settlement'] === 'refund' ? ['method' => $data['refund_method'], 'account_id' => $data['refund_account_id'] ?? null] : null;
        $return = $this->domain(fn () => $this->sales->createReturn($sale, $qty, $request->user(), $data['reason'], $refund, (bool) ($data['restock'] ?? true)));

        return $this->created(new SaleResource($this->load($return->fresh())));
    }

    /** Shared by sales and purchases: header query with filters, search and sorting. */
    public function headers(Request $request, array $types)
    {
        $bid = $this->businessId();
        $q = Transaction::query()->from('transactions as t')->leftJoin('customer as c', fn ($j) => $j->on('c.id', '=', 't.customerid')->where('c.businessid', '=', $bid))
            ->where('t.businessid', $bid)->whereIn('t.type', $types)->select('t.*', 'c.name as m24_party');
        if (! $request->boolean('include_void')) {
            $q->where(fn ($w) => $w->whereNull('t.status')->orWhereNotIn('t.status', ['Deleted']));
        }
        if ($request->filled('period') || $request->filled('from') || $request->filled('to')) {
            $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
            $p = $request->filled('period') ? Period::fromRequest($request) : Period::make('custom', $request->query('from'), $request->query('to'));
            $q->whereBetween('t.transdate', [$p->from, $p->to]);
        }
        ListQuery::apply($request, $q, ['t.transid', 'c.name', 't.remarks', 't.external_ref'],
            ['transdate' => 't.transdate', 'amounttotal' => 't.amounttotal', 'created_at' => 't.created_at', 'updated_at' => 't.updated_at'],
            ['status' => 't.status', 'payment' => 't.payment', 'customerid' => 't.customerid', 'category' => 't.category', 'source' => 't.source', 'location_id' => 't.location_id'],
            '-transdate', 't.updated_at');

        return $q;
    }

    public function find(string $transid, array $types): Transaction
    {
        $bid = $this->businessId();

        return Transaction::where('businessid', $bid)->where('transid', $transid)->whereIn('type', $types)->firstOrFail();
    }

    public function load(Transaction $t): Transaction
    {
        $bid = $t->businessid;
        $t->m24_lines = TransactionDetail::where('businessid', $bid)->where('transid', $t->transid)->orderBy('id')->get();
        $t->m24_payments = TransactionPayment::where('businessid', $bid)->where('transid', $t->transid)->orderBy('id')->get();
        $t->m24_party = $t->customerid ? \App\Models\Customer::where('businessid', $bid)->whereKey($t->customerid)->value('name') : null;

        return $t;
    }
}
