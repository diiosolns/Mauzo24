<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Operations\GoodsReceipt;
use App\Models\Operations\PurchaseOrder;
use App\Models\Operations\StockLocation;
use App\Models\Product;
use App\Services\Operations\Idempotency;
use App\Services\Purchases\PurchaseService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Goods received notes: stock in + supplier invoice, against an order or directly. */
class GoodsReceiptController extends Controller
{
    use Concerns;

    public function __construct(private PurchaseService $purchases) {}

    public function index()
    {
        return view('operations.purchases.receipts', ['receipts' => GoodsReceipt::with('supplier', 'order')->where('businessid', $this->businessId())->latest('id')->paginate(25)]);
    }

    public function create(Request $request)
    {
        $bid = $this->businessId();
        $po = $request->query('po') ? PurchaseOrder::with('lines.product', 'supplier')->where('businessid', $bid)->findOrFail($request->query('po')) : null;

        return view('operations.purchases.receive', [
            'po' => $po,
            'suppliers' => Customer::where('businessid', $bid)->where('type', 'Supplier')->orderBy('name')->get(),
            'products' => Product::where('businessid', $bid)->where(fn ($q) => $q->whereNull('cat')->orWhere('cat', '!=', 'Service'))->orderBy('name')->get(),
            'locations' => StockLocation::where('businessid', $bid)->where('is_active', true)->orderByDesc('is_default')->get(),
            'accounts' => $this->accounts(), 'methods' => config('operations.payment_methods'),
        ]);
    }

    public function store(Request $request, Idempotency $idem)
    {
        $bid = $this->businessId();
        $data = $request->validate([
            'purchase_order_id' => ['nullable', 'integer'], 'supplier_id' => ['required', 'integer'],
            'location_id' => ['nullable', 'integer', Rule::exists('stock_locations', 'id')->where('businessid', $bid)],
            'supplier_invoice_no' => ['nullable', 'string', 'max:100'], 'received_date' => ['nullable', 'date'], 'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'lines' => ['required', 'array', 'min:1'], 'lines.*.product_id' => ['required', 'integer'], 'lines.*.qty' => ['nullable', 'numeric', 'min:0'],
            'lines.*.unit_cost' => ['required', 'numeric', 'min:0'], 'lines.*.purchase_order_line_id' => ['nullable', 'integer'],
            'lines.*.batch_no' => ['nullable', 'string', 'max:80'], 'lines.*.expiry_date' => ['nullable', 'date'],
            'pay_amount' => ['nullable', 'numeric', 'min:0'], 'pay_method' => ['nullable', Rule::in(array_keys(config('operations.payment_methods')))],
            'pay_account_id' => $this->accountRule(), 'idempotency_key' => ['nullable', 'string', 'max:64'],
        ]);
        $po = ! empty($data['purchase_order_id']) ? PurchaseOrder::where('businessid', $bid)->findOrFail($data['purchase_order_id']) : null;
        $payment = ! empty($data['pay_amount']) ? ['method' => $data['pay_method'] ?? 'cash', 'amount' => (float) $data['pay_amount'], 'account_id' => $data['pay_account_id'] ?? null] : null;

        return $this->attempt(function () use ($idem, $bid, $data, $request, $po, $payment) {
            [$id] = $idem->once($bid, $data['idempotency_key'] ?? null, 'grn.create', fn () => $this->purchases->receive($bid, (int) $data['supplier_id'], $data['lines'],
                ['supplier_invoice_no' => $data['supplier_invoice_no'] ?? null, 'received_date' => $data['received_date'] ?? null, 'due_date' => $data['due_date'] ?? null,
                    'location_id' => $data['location_id'] ?? null, 'notes' => $data['notes'] ?? null, 'payment' => $payment], $request->user(), $po)->id);

            return GoodsReceipt::find($id);
        }, fn ($grn) => __('Goods received (:v1); supplier invoice #:v2 created.', ['v1' => $grn->grn_number, 'v2' => $grn->transid]), fn ($grn) => route('ops.grn.show', $grn->id));
    }

    public function show(string $grn)
    {
        return view('operations.purchases.receipt-show', ['grn' => GoodsReceipt::with('lines.product', 'supplier', 'order')->where('businessid', $this->businessId())->findOrFail($grn)]);
    }
}
