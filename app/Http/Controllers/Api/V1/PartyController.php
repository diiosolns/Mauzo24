<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\PartyRequest;
use App\Http\Requests\Api\PaymentRequest;
use App\Http\Resources\Api\PartyResource;
use App\Models\Customer;
use App\Services\Audit\AuditLogger;
use App\Services\Purchases\PurchaseService;
use App\Services\Sales\CustomerStatement;
use App\Services\Sales\SaleService;
use App\Support\Api\ApiResponse;
use App\Support\Api\ListQuery;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** Phase 9 — customers and suppliers (legacy `customer` table, type = Customer | Supplier). */
class PartyController extends Controller
{
    use Concerns;

    public function __construct(private AuditLogger $audit) {}

    public function customers(Request $request)
    {
        return $this->list($request, 'Customer');
    }

    public function suppliers(Request $request)
    {
        return $this->list($request, 'Supplier');
    }

    private function list(Request $request, string $type)
    {
        $q = Customer::forBusiness($this->businessId())->where('type', $type);
        ListQuery::apply($request, $q, ['name', 'phone', 'email', 'tin'], ['name' => 'name', 'created_at' => 'created_at', 'updated_at' => 'updated_at'],
            ['status' => 'status'], 'name');

        return ApiResponse::list(ListQuery::paginate($request, $q), PartyResource::class);
    }

    public function showCustomer(int $id, SaleService $sales)
    {
        $c = $this->find($id, 'Customer');
        $c->m24_balance = $sales->customerBalance($this->businessId(), $c->id);

        return ApiResponse::item(new PartyResource($c));
    }

    public function showSupplier(int $id, PurchaseService $purchases)
    {
        $this->requirePermission('suppliers.manage', 'purchases.view');
        $s = $this->find($id, 'Supplier');
        $s->m24_balance = $purchases->supplierBalance($this->businessId(), $s->id);

        return ApiResponse::item(new PartyResource($s));
    }

    public function storeSupplier(PartyRequest $request)
    {
        $s = Customer::create($request->safe()->except(['type', 'expected_updated_at']) + [
            'businessid' => $this->businessId(), 'userid' => $request->user()->id, 'type' => 'Supplier', 'status' => 'Active',
        ]);
        $this->audit->log('customer.created', $s, new: $s->only(['name', 'type']), meta: ['via' => 'api']);

        return $this->created(new PartyResource($s));
    }

    public function update(PartyRequest $request, int $id)
    {
        $party = Customer::forBusiness($this->businessId())->findOrFail($id);
        $this->requirePermission($party->type === 'Supplier' ? 'suppliers.manage' : 'customers.manage');
        $this->guardConflict($request, $party->updated_at, fn () => (new PartyResource($party))->resolve($request));
        $data = $request->safe()->except(['type', 'expected_updated_at']);   // the type of an existing record never changes
        $old = $party->only(array_keys($data));
        $party->fill($data)->save();
        $this->audit->log('customer.updated', $party, $old, $party->only(array_keys($data)), meta: ['via' => 'api']);

        return ApiResponse::item(new PartyResource($party->fresh()));
    }

    public function destroy(int $id)
    {
        $party = Customer::forBusiness($this->businessId())->findOrFail($id);
        $this->requirePermission($party->type === 'Supplier' ? 'suppliers.manage' : 'customers.manage');
        $used = \App\Models\Transaction::where('businessid', $this->businessId())->where('customerid', $party->id)->exists();
        if ($used) {
            return ApiResponse::error('in_use', __('This :v1 has transactions and cannot be deleted. Set it inactive instead.', ['v1' => strtolower(__($party->type))]), 409);
        }
        $this->audit->log('customer.deleted', $party, old: $party->only(['name', 'type', 'phone']), meta: ['via' => 'api']);
        $party->delete();

        return ApiResponse::message(__('Record deleted successfully.'));
    }

    public function statement(Request $request, int $id, CustomerStatement $statements)
    {
        $c = $this->find($id, 'Customer');
        $data = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $from = CarbonImmutable::parse($data['from'] ?? now()->startOfMonth());
        $to = CarbonImmutable::parse($data['to'] ?? now());

        return ApiResponse::item($statements->build($this->businessId(), $c, $from->startOfDay(), $to->endOfDay()));
    }

    public function receivePayment(PaymentRequest $request, int $id, SaleService $sales)
    {
        $c = $this->find($id, 'Customer');
        $made = $this->domain(fn () => $sales->receiveCustomerPayment($this->businessId(), $c, (float) $request->input('amount'), $request->input('method'),
            $request->input('account_id'), $request->input('reference'), $request->input('invoice_transids')));
        $this->audit->log('customer.payment_received', $c, new: ['amount' => (float) $request->input('amount'), 'payments' => collect($made)->pluck('id')], meta: ['via' => 'api']);

        return $this->created(['customer_id' => $c->id, 'balance' => $sales->customerBalance($this->businessId(), $c->id), 'payments' => $this->payments($made)]);
    }

    public function paySupplier(PaymentRequest $request, int $id, PurchaseService $purchases)
    {
        $s = $this->find($id, 'Supplier');
        $made = $this->domain(fn () => $purchases->paySupplier($this->businessId(), $s, (float) $request->input('amount'),
            ['method' => $request->input('method'), 'account_id' => $request->input('account_id'), 'reference' => $request->input('reference')]));
        $this->audit->log('supplier.paid', $s, new: ['amount' => (float) $request->input('amount'), 'payments' => collect($made)->pluck('id')], meta: ['via' => 'api']);

        return $this->created(['supplier_id' => $s->id, 'balance' => $purchases->supplierBalance($this->businessId(), $s->id), 'payments' => $this->payments($made)]);
    }

    private function find(int $id, string $type): Customer
    {
        return Customer::forBusiness($this->businessId())->where('type', $type)->findOrFail($id);
    }

    private function payments(array $made): array
    {
        return collect($made)->map(fn ($p) => ['id' => $p->id, 'receipt_no' => $p->receipt_no, 'transid' => $p->transid, 'amount' => (float) $p->amount,
            'method' => $p->method, 'account_id' => $p->account_id])->values()->all();
    }
}
