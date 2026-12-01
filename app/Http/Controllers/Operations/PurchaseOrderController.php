<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Operations\PurchaseOrder;
use App\Models\Operations\StockLocation;
use App\Models\Product;
use App\Services\Operations\Idempotency;
use App\Services\Purchases\PurchaseService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PurchaseOrderController extends Controller
{
    use Concerns;

    public function __construct(private PurchaseService $purchases) {}

    private function order(string $id): PurchaseOrder
    {
        return PurchaseOrder::with('lines.product', 'supplier', 'receipts')->where('businessid', $this->businessId())->findOrFail($id);
    }

    public function index(Request $request)
    {
        $orders = PurchaseOrder::with('supplier')->where('businessid', $this->businessId())
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))->latest('id')->paginate(25)->withQueryString();

        return view('operations.purchases.orders', ['orders' => $orders]);
    }

    public function create(Request $request)
    {
        $bid = $this->businessId();

        return view('operations.purchases.order-form', [
            'suppliers' => Customer::where('businessid', $bid)->where('type', 'Supplier')->orderBy('name')->get(),
            'products' => Product::where('businessid', $bid)->where(fn ($q) => $q->whereNull('cat')->orWhere('cat', '!=', 'Service'))->orderBy('name')->get(),
            'locations' => StockLocation::where('businessid', $bid)->where('is_active', true)->orderByDesc('is_default')->get(),
            'selectedSupplier' => $request->query('supplier'),
        ]);
    }

    public function store(Request $request, Idempotency $idem)
    {
        $bid = $this->businessId();
        $data = $request->validate([
            'supplier_id' => ['required', 'integer'], 'location_id' => ['nullable', 'integer', Rule::exists('stock_locations', 'id')->where('businessid', $bid)],
            'order_date' => ['nullable', 'date'], 'expected_date' => ['nullable', 'date'], 'notes' => ['nullable', 'string', 'max:1000'],
            'lines' => ['required', 'array', 'min:1'], 'lines.*.product_id' => ['required', 'integer'],
            'lines.*.qty' => ['required', 'numeric', 'gt:0'], 'lines.*.unit_cost' => ['required', 'numeric', 'min:0'],
            'action' => ['nullable', Rule::in(['draft', 'order'])], 'idempotency_key' => ['nullable', 'string', 'max:64'],
        ]);

        return $this->attempt(function () use ($idem, $bid, $data, $request) {
            [$id] = $idem->once($bid, $data['idempotency_key'] ?? null, 'po.create', fn () => $this->purchases->createOrder($bid, (int) $data['supplier_id'], $data['lines'],
                $data + ['submit' => ($data['action'] ?? 'order') === 'order'], $request->user())->id);

            return PurchaseOrder::find($id);
        }, fn ($po) => __('Purchase order :v1 :v2', ['v1' => $po->po_number, 'v2' => ($po->status==='draft'?'saved as draft.':'created.')]), fn ($po) => route('ops.po.show', $po->id));
    }

    public function show(string $po)
    {
        return view('operations.purchases.order-show', ['po' => $this->order($po)]);
    }

    public function submit(string $po)
    {
        $order = $this->order($po);

        return $this->attempt(fn () => $this->purchases->submitOrder($order), __('Order :v1 sent to the supplier.', ['v1' => $order->po_number]));
    }

    public function cancel(Request $request, string $po)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $order = $this->order($po);

        return $this->attempt(fn () => $this->purchases->cancelOrder($order, $data['reason']), __('Order :v1 cancelled.', ['v1' => $order->po_number]));
    }

    public function close(string $po)
    {
        $order = $this->order($po);

        return $this->attempt(fn () => $this->purchases->closeOrder($order), __('Order :v1 closed; the remaining quantity is no longer expected.', ['v1' => $order->po_number]));
    }
}
