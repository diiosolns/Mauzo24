<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Operations\StockLocation;
use App\Models\Product;
use App\Services\Inventory\InsufficientStock;
use App\Services\Operations\BusinessSettings;
use App\Services\Operations\Idempotency;
use App\Services\Sales\SaleService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Point of sale: product search / barcode scan, cart, discounts, taxes, split payments, credit. */
class PosController extends Controller
{
    use Concerns;

    public function index(BusinessSettings $settings)
    {
        $bid = $this->businessId();

        return view('operations.pos.index', [
            'settings' => $settings->all($bid),
            'customers' => Customer::where('businessid', $bid)->where('type', 'Customer')->where('status', 'Active')->orderBy('name')
                ->get(['id', 'name', 'phone', 'credit_limit', 'discount_rate']),
            'accounts' => $this->accounts(),
            'locations' => StockLocation::where('businessid', $bid)->where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get(),
            'methods' => config('operations.payment_methods'),
            'canApprove' => $this->can('sales.approve'),
        ]);
    }

    /** Search by name, barcode or category (also used by the barcode scanner). */
    public function products(Request $request)
    {
        $term = trim((string) $request->query('q'));
        $exact = $term !== '' ? Product::where('businessid', $this->businessId())->where('barcode', $term)->first() : null;
        $rows = $exact ? collect([$exact]) : Product::where('businessid', $this->businessId())
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%$term%")->orWhere('barcode', 'like', "$term%")->orWhere('type', 'like', "%$term%")))
            ->orderBy('name')->limit(30)->get();

        return response()->json(['results' => $rows->map(fn (Product $p) => [
            'id' => $p->id, 'name' => $p->name.($p->variant_label ? ' · '.$p->variant_label : ''), 'barcode' => $p->barcode, 'category' => $p->type,
            'unit' => $p->unit, 'price' => (float) ($p->selling_price ?? $p->unitprice), 'stock' => (float) $p->qnty,
            'is_service' => $p->cat === 'Service', 'tax_exempt' => (bool) $p->tax_exempt,
        ])->values(), 'exact' => (bool) $exact]);
    }

    public function store(Request $request, SaleService $sales, Idempotency $idem)
    {
        $bid = $this->businessId();
        $data = $request->validate([
            'customer_id' => ['nullable', 'integer', Rule::exists('customer', 'id')->where('businessid', $bid)->where('type', 'Customer')],
            'location_id' => ['nullable', 'integer', Rule::exists('stock_locations', 'id')->where('businessid', $bid)],
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'numeric', 'gt:0', 'max:1000000'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.discount' => ['nullable', 'numeric', 'min:0'],
            'invoice_discount' => ['nullable', 'numeric', 'min:0'],
            'payments' => ['nullable', 'array', 'max:5'],
            'payments.*.method' => ['required_with:payments', Rule::in(array_keys(config('operations.payment_methods')))],
            'payments.*.amount' => ['nullable', 'numeric', 'min:0'],
            'payments.*.account_id' => $this->accountRule(),
            'payments.*.reference' => ['nullable', 'string', 'max:100'],
            'due_date' => ['nullable', 'date'],
            'remarks' => ['nullable', 'string', 'max:500'],
            'idempotency_key' => ['nullable', 'string', 'max:64'],
        ]);
        // Selling below the list price needs the discount permission path: prices are taken as entered, discounts are checked by the approval rules.
        try {
            [$transid] = $idem->once($bid, $data['idempotency_key'] ?? null, 'pos.sale',
                fn () => $sales->create($bid, $data + ['source' => 'pos'], $request->user())->transid, $request->user()->id);
        } catch (InsufficientStock|\RuntimeException $e) {
            if ($request->expectsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }

            return back()->withInput()->with('error', $e->getMessage());
        }
        $sale = \App\Models\Transaction::where('businessid', $bid)->where('transid', $transid)->firstOrFail();
        $message = $sale->status === 'Pending' ? 'Sale #'.$transid.' saved and held for approval.' : 'Sale #'.$transid.' completed.';
        if ($request->expectsJson()) {
            return response()->json(['transid' => $transid, 'status' => $sale->status, 'message' => $message,
                'receipt_url' => route('ops.sales.receipt', $transid), 'show_url' => route('ops.sales.show', $transid)]);
        }

        return redirect()->route('ops.sales.show', $transid)->with('success', $message);
    }
}
