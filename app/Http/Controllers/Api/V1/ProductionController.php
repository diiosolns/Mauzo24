<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Production;
use App\Services\Specialized\ProductionService;
use App\Support\Api\ApiResponse;
use App\Support\Api\ListQuery;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Phase 9 — production: recipes (bill of materials) and production runs. */
class ProductionController extends Controller
{
    use Concerns;

    public function __construct(private ProductionService $production) {}

    public function recipes(Request $request)
    {
        $data = $request->validate(['product_id' => ['required', 'integer']]);
        $product = Product::forBusiness($this->businessId())->findOrFail($data['product_id']);

        return ApiResponse::item(collect($this->production->recipe($this->businessId(), $product->id))->map(fn ($r) => is_array($r) ? $r : (method_exists($r, 'toArray') ? $r->toArray() : (array) $r))->values());
    }

    public function index(Request $request)
    {
        $q = Production::forBusiness($this->businessId());
        ListQuery::apply($request, $q, ['productionid', 'remarks'], ['created_at' => 'created_at', 'updated_at' => 'updated_at'], ['status' => 'status', 'productid' => 'productid'], '-id');
        $page = ListQuery::paginate($request, $q);
        $page->through(fn ($p) => ['id' => $p->id, 'productionid' => $p->productionid, 'product_id' => (int) $p->productid, 'qty' => (float) $p->qnty,
            'total_cost' => (float) $p->totalprice, 'unit_cost' => $p->unit_cost !== null ? (float) $p->unit_cost : null, 'location_id' => $p->location_id,
            'status' => $p->status, 'remarks' => $p->remarks, 'posted_at' => optional($p->posted_at)->utc()->toIso8601ZuluString(),
            'cancelled_at' => optional($p->cancelled_at)->utc()->toIso8601ZuluString(), 'updated_at' => optional($p->updated_at)->utc()->toIso8601ZuluString()]);

        return response()->json($page->toArray());
    }

    public function store(Request $request)
    {
        $bid = $this->businessId();
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'qty' => ['required', 'numeric', 'gt:0', 'max:100000000'],
            'extra_cost' => ['nullable', 'numeric', 'min:0'],
            'location_id' => ['nullable', 'integer', Rule::exists('stock_locations', 'id')->where('businessid', $bid)],
            'materials' => ['nullable', 'array', 'max:100'],
            'materials.*.product_id' => ['required_with:materials', 'integer'],
            'materials.*.qty' => ['required_with:materials', 'numeric', 'gt:0'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);
        $materials = isset($data['materials']) ? collect($data['materials'])->mapWithKeys(fn ($m) => [(int) $m['product_id'] => (float) $m['qty']])->all() : null;
        $run = $this->domain(fn () => $this->production->run($bid, (int) $data['product_id'], (float) $data['qty'], $request->user(), $materials ?: null,
            (float) ($data['extra_cost'] ?? 0), $data['location_id'] ?? null, $data['remarks'] ?? null));

        return $this->created(['id' => $run->id, 'productionid' => $run->productionid, 'product_id' => (int) $run->productid, 'qty' => (float) $run->qnty,
            'total_cost' => (float) $run->totalprice, 'unit_cost' => (float) $run->unit_cost, 'status' => $run->status]);
    }
}
