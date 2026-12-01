<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Operations\StockBatch;
use App\Models\Operations\StockLocation;
use App\Models\Operations\StockMovement;
use App\Models\Product;
use App\Services\Inventory\InventoryOperations;
use App\Services\Inventory\StockLedger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Inventory: overview, movement ledger, stock card, adjustments, transfers, valuation, alerts, batches. */
class StockController extends Controller
{
    use Concerns;

    public function __construct(private InventoryOperations $inventory, private StockLedger $ledger) {}

    private function product(string $id): Product
    {
        return Product::where('businessid', $this->businessId())->findOrFail($id);
    }

    private function locations()
    {
        $this->ledger->defaultLocation($this->businessId());

        return StockLocation::where('businessid', $this->businessId())->where('is_active', true)->orderByDesc('is_default')->orderBy('name')->get();
    }

    public function index(Request $request)
    {
        $bid = $this->businessId();
        $products = Product::where('businessid', $bid)->where(fn ($q) => $q->whereNull('cat')->orWhere('cat', '!=', 'Service'))
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%$t%")->orWhere('barcode', 'like', "$t%")))
            ->when($request->query('category'), fn ($q, $c) => $q->where('type', $c))->orderBy('name')->paginate(50)->withQueryString();

        return view('operations.stock.index', [
            'products' => $products, 'locations' => $this->locations(), 'categories' => Product::where('businessid', $bid)->whereNotNull('type')->distinct()->orderBy('type')->pluck('type'),
            'types' => InventoryOperations::MANUAL_TYPES, 'alerts' => $this->inventory->alerts($bid), 'threshold' => (float) config('analytics.low_stock_threshold'),
        ]);
    }

    public function movements(Request $request)
    {
        $bid = $this->businessId();
        $rows = StockMovement::with('product', 'location', 'user', 'batch')->where('businessid', $bid)
            ->when($request->query('product'), fn ($q, $p) => $q->where('product_id', $p))
            ->when($request->query('type'), fn ($q, $t) => $q->where('movement_type', $t))
            ->when($request->query('location'), fn ($q, $l) => $q->where('location_id', $l))
            ->when($request->query('from'), fn ($q, $d) => $q->where('created_at', '>=', \Carbon\Carbon::parse($d)->startOfDay()))
            ->when($request->query('to'), fn ($q, $d) => $q->where('created_at', '<=', \Carbon\Carbon::parse($d)->endOfDay()))
            ->latest('id')->paginate(50)->withQueryString();

        return view('operations.stock.movements', ['rows' => $rows, 'locations' => $this->locations(),
            'products' => Product::where('businessid', $bid)->orderBy('name')->get(['id', 'name'])]);
    }

    public function card(string $product)
    {
        $p = $this->product($product);
        $locations = $this->locations();

        return view('operations.stock.card', [
            'product' => $p, 'movements' => StockMovement::with('location', 'user')->where('businessid', $p->businessid)->where('product_id', $p->id)->latest('id')->paginate(50),
            'balances' => $locations->map(fn ($l) => ['location' => $l, 'qty' => $this->ledger->locationBalance($p, $l->id)]),
            'batches' => StockBatch::where('businessid', $p->businessid)->where('product_id', $p->id)->where('qty_remaining', '>', 0)->orderBy('expiry_date')->get(),
            'locations' => $locations, 'types' => InventoryOperations::MANUAL_TYPES, 'avg' => StockLedger::averageCost($p),
        ]);
    }

    public function adjust(Request $request)
    {
        $bid = $this->businessId();
        $data = $request->validate([
            'product_id' => ['required', 'integer'], 'type' => ['required', Rule::in(array_keys(InventoryOperations::MANUAL_TYPES))],
            'qty' => ['required', 'numeric', 'gt:0'], 'unit_cost' => ['nullable', 'numeric', 'min:0'], 'reason' => ['required', 'string', 'max:500'],
            'location_id' => ['nullable', 'integer', Rule::exists('stock_locations', 'id')->where('businessid', $bid)],
            'batch_id' => ['nullable', 'integer', Rule::exists('stock_batches', 'id')->where('businessid', $bid)],
            'batch_no' => ['nullable', 'string', 'max:80'], 'expiry_date' => ['nullable', 'date'],
        ]);
        $p = $this->product((string) $data['product_id']);

        return $this->attempt(fn () => $this->inventory->adjust($p, $data['type'], (float) $data['qty'], isset($data['unit_cost']) ? (float) $data['unit_cost'] : null,
            $data['reason'], $data['location_id'] ?? null, $data['batch_id'] ?? null, ['batch_no' => $data['batch_no'] ?? null, 'expiry_date' => $data['expiry_date'] ?? null]),
            fn ($m) => __(':v1: :v2 :v3 recorded.', ['v1' => (config('operations.stock_movement_types')[$m->movement_type]??$m->movement_type), 'v2' => rtrim(rtrim(number_format(abs($m->quantity),2),'0'),'.'), 'v3' => $p->name]));
    }

    public function transfer(Request $request)
    {
        $bid = $this->businessId();
        $data = $request->validate([
            'product_id' => ['required', 'integer'], 'qty' => ['required', 'numeric', 'gt:0'], 'note' => ['nullable', 'string', 'max:500'],
            'from_location_id' => ['required', 'integer', Rule::exists('stock_locations', 'id')->where('businessid', $bid)],
            'to_location_id' => ['required', 'integer', 'different:from_location_id', Rule::exists('stock_locations', 'id')->where('businessid', $bid)],
        ]);
        $p = $this->product((string) $data['product_id']);

        return $this->attempt(fn () => $this->ledger->transfer($p, (float) $data['qty'], (int) $data['from_location_id'], (int) $data['to_location_id'], $data['note'] ?? null), __('Transferred :v1 × :v2.', ['v1' => $data['qty'], 'v2' => $p->name]));
    }

    public function valuation(Request $request)
    {
        $bid = $this->businessId();
        $locationId = $request->query('location') ? (int) $request->query('location') : null;

        return view('operations.stock.valuation', [
            'val' => $this->inventory->valuation($bid, $locationId, $request->query('category')), 'locations' => $this->locations(),
            'categories' => Product::where('businessid', $bid)->whereNotNull('type')->distinct()->orderBy('type')->pluck('type'),
        ]);
    }

    public function alerts()
    {
        return view('operations.stock.alerts', ['alerts' => $this->inventory->alerts($this->businessId()), 'threshold' => (float) config('analytics.low_stock_threshold')]);
    }

    public function batches(Request $request)
    {
        $rows = StockBatch::with('product', 'location')->where('businessid', $this->businessId())
            ->when(! $request->boolean('all'), fn ($q) => $q->where('qty_remaining', '>', 0))
            ->orderByRaw('CASE WHEN expiry_date IS NULL THEN 1 ELSE 0 END')->orderBy('expiry_date')->paginate(50)->withQueryString();

        return view('operations.stock.batches', ['rows' => $rows]);
    }
}
