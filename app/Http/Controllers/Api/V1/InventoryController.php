<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\StockMovementResource;
use App\Models\Operations\StockLocation;
use App\Models\Operations\StockMovement;
use App\Models\Product;
use App\Services\Inventory\InventoryOperations;
use App\Services\Inventory\StockLedger;
use App\Support\Api\ApiResponse;
use App\Support\Api\ListQuery;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Phase 9 — stock on hand, valuation, alerts, adjustments, transfers and the movement ledger. */
class InventoryController extends Controller
{
    use Concerns;

    /** Stock balances (goods only), with value at weighted-average cost. */
    public function index(Request $request, InventoryOperations $ops)
    {
        $data = $request->validate(['location_id' => ['nullable', 'integer'], 'category' => ['nullable', 'string', 'max:50']]);
        $v = $ops->valuation($this->businessId(), $data['location_id'] ?? null, $data['category'] ?? null);

        return ApiResponse::item($v['rows']->values(), 200, ['total_quantity' => $v['quantity'], 'total_value' => $v['value']]);
    }

    public function valuation(Request $request, InventoryOperations $ops)
    {
        $v = $ops->valuation($this->businessId(), $request->integer('location_id') ?: null);
        $byCategory = $v['rows']->groupBy('category')->map(fn ($rows, $cat) => ['category' => $cat ?: null, 'items' => $rows->count(),
            'quantity' => round($rows->sum('qty'), 4), 'value' => round($rows->sum('value'), 2)])->values();

        return ApiResponse::item(['total_quantity' => $v['quantity'], 'total_value' => $v['value'], 'by_category' => $byCategory]);
    }

    public function alerts(InventoryOperations $ops)
    {
        $a = $ops->alerts($this->businessId());
        $p = fn ($rows) => $rows->map(fn ($x) => ['id' => $x->id, 'name' => $x->name, 'qnty' => (float) $x->qnty, 'reorder_level' => $x->reorder_level !== null ? (float) $x->reorder_level : null])->values();
        $b = fn ($rows) => $rows->map(fn ($x) => ['id' => $x->id, 'product_id' => $x->product_id, 'batch_no' => $x->batch_no, 'qty_remaining' => (float) $x->qty_remaining,
            'expiry_date' => optional($x->expiry_date)->toDateString()])->values();

        return ApiResponse::item(['out_of_stock' => $p($a['out_of_stock']), 'low_stock' => $p($a['low_stock']), 'expired' => $b($a['expired']),
            'expiring' => $b($a['expiring']), 'expiry_days' => $a['expiry_days']]);
    }

    public function locations()
    {
        return ApiResponse::item(StockLocation::where('businessid', $this->businessId())->orderByDesc('is_default')->orderBy('name')->get()
            ->map(fn ($l) => ['id' => $l->id, 'name' => $l->name, 'code' => $l->code, 'address' => $l->address, 'is_default' => (bool) $l->is_default,
                'is_active' => (bool) $l->is_active, 'updated_at' => optional($l->updated_at)->utc()->toIso8601ZuluString()]));
    }

    public function adjust(Request $request, InventoryOperations $ops)
    {
        $bid = $this->businessId();
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'type' => ['required', Rule::in(array_keys(InventoryOperations::MANUAL_TYPES))],
            'qty' => ['required', 'numeric', 'gt:0', 'max:100000000'],
            'unit_cost' => ['nullable', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
            'location_id' => ['nullable', 'integer', Rule::exists('stock_locations', 'id')->where('businessid', $bid)],
            'batch_id' => ['nullable', 'integer'],
            'batch.batch_no' => ['nullable', 'string', 'max:50'],
            'batch.expiry_date' => ['nullable', 'date'],
        ]);
        $product = Product::forBusiness($bid)->findOrFail($data['product_id']);
        $m = $this->domain(fn () => $ops->adjust($product, $data['type'], (float) $data['qty'], isset($data['unit_cost']) ? (float) $data['unit_cost'] : null,
            $data['reason'], $data['location_id'] ?? null, $data['batch_id'] ?? null, $data['batch'] ?? null));

        return $this->created(new StockMovementResource($m), ['product_qnty' => (float) $product->fresh()->qnty]);
    }

    public function transfer(Request $request, StockLedger $ledger)
    {
        $bid = $this->businessId();
        $data = $request->validate([
            'product_id' => ['required', 'integer'], 'qty' => ['required', 'numeric', 'gt:0'], 'note' => ['nullable', 'string', 'max:500'],
            'from_location_id' => ['required', 'integer', Rule::exists('stock_locations', 'id')->where('businessid', $bid)],
            'to_location_id' => ['required', 'integer', 'different:from_location_id', Rule::exists('stock_locations', 'id')->where('businessid', $bid)],
        ]);
        $product = Product::forBusiness($bid)->findOrFail($data['product_id']);
        $moves = $this->domain(fn () => $ledger->transfer($product, (float) $data['qty'], (int) $data['from_location_id'], (int) $data['to_location_id'], $data['note'] ?? null, $request->user()->id));

        return $this->created(collect($moves)->map(fn ($m) => (new StockMovementResource($m))->resolve($request))->values());
    }

    public function movements(Request $request)
    {
        $bid = $this->businessId();
        $q = StockMovement::query()->from('stock_movements as m')->leftJoin('product as p', 'p.id', '=', 'm.product_id')
            ->where('m.businessid', $bid)->select('m.*', 'p.name as m24_product');
        if ($request->filled('from') || $request->filled('to')) {
            $d = $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date']]);
            $q->when($d['from'] ?? null, fn ($w, $v) => $w->where('m.created_at', '>=', \Carbon\Carbon::parse($v)->startOfDay()))
                ->when($d['to'] ?? null, fn ($w, $v) => $w->where('m.created_at', '<=', \Carbon\Carbon::parse($v)->endOfDay()));
        }
        ListQuery::apply($request, $q, ['p.name', 'm.reference_id', 'm.note'], ['created_at' => 'm.created_at'],
            ['product_id' => 'm.product_id', 'location_id' => 'm.location_id', 'movement_type' => 'm.movement_type', 'reference_type' => 'm.reference_type'],
            '-id', 'm.created_at');

        return ApiResponse::list(ListQuery::paginate($request, $q), StockMovementResource::class);
    }
}
