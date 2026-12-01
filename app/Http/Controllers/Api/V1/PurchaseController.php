<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\PaymentRequest;
use App\Http\Requests\Api\PurchaseRequest;
use App\Http\Resources\Api\SaleResource;
use App\Models\Operations\PurchaseOrder;
use App\Services\Purchases\PurchaseService;
use App\Support\Api\ApiResponse;
use App\Support\Api\ListQuery;
use App\Support\Legacy\TransactionTypes;
use Illuminate\Http\Request;

/** Phase 9 — purchases (supplier invoices) and goods received, through PurchaseService. */
class PurchaseController extends Controller
{
    use Concerns;

    public function __construct(private PurchaseService $purchases, private SaleController $headers) {}

    public function index(Request $request)
    {
        return ApiResponse::list(ListQuery::paginate($request, $this->headers->headers($request, TransactionTypes::PURCHASE_ALIASES)), SaleResource::class);
    }

    public function show(string $transid)
    {
        return ApiResponse::item(new SaleResource($this->headers->load($this->headers->find($transid, TransactionTypes::PURCHASE_ALIASES))));
    }

    public function store(PurchaseRequest $request)
    {
        $bid = $this->businessId();
        $data = $request->validated();
        $po = ! empty($data['purchase_order_id']) ? PurchaseOrder::where('businessid', $bid)->findOrFail($data['purchase_order_id']) : null;
        $payment = ! empty($data['payment']['amount']) ? ['method' => $data['payment']['method'], 'amount' => (float) $data['payment']['amount'],
            'account_id' => $data['payment']['account_id'] ?? null, 'reference' => $data['payment']['reference'] ?? null] : null;
        $grn = $this->domain(fn () => $this->purchases->receive($bid, (int) $data['supplier_id'], $data['lines'], [
            'supplier_invoice_no' => $data['supplier_invoice_no'] ?? null, 'received_date' => $data['received_date'] ?? null, 'due_date' => $data['due_date'] ?? null,
            'location_id' => $data['location_id'] ?? null, 'notes' => $data['notes'] ?? null, 'payment' => $payment,
        ], $request->user(), $po));
        $bill = $this->headers->find($grn->transid, TransactionTypes::PURCHASE_ALIASES);

        return $this->created(new SaleResource($this->headers->load($bill)), ['grn_number' => $grn->grn_number, 'goods_receipt_id' => $grn->id]);
    }

    public function pay(PaymentRequest $request, string $transid)
    {
        $bill = $this->headers->find($transid, TransactionTypes::PURCHASE_ALIASES);
        $this->domain(fn () => $this->purchases->payBill($bill, $request->safe()->only(['amount', 'method', 'account_id', 'reference', 'paid_at'])));

        return $this->created(new SaleResource($this->headers->load($bill->fresh())));
    }
}
