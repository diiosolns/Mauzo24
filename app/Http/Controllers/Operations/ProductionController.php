<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Operations\StockLocation;
use App\Models\Product;
use App\Models\Production;
use App\Models\ProductionDetail;
use App\Models\Ratio;
use App\Services\Specialized\ProductionService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Production runs (materials → finished goods) and recipes (bill of materials). */
class ProductionController extends Controller
{
    use Concerns;

    public function __construct(private ProductionService $production) {}

    private function stockProducts()
    {
        return Product::where('businessid', $this->businessId())->where(fn ($q) => $q->whereNull('cat')->orWhere('cat', '!=', 'Service'))->orderBy('name')->get();
    }

    public function index()
    {
        return view('operations.production.index', [
            'runs' => Production::with('product', 'user')->where('businessid', $this->businessId())->latest('id')->paginate(25),
        ]);
    }

    public function create(Request $request)
    {
        $productId = $request->query('product');

        return view('operations.production.create', [
            'products' => $this->stockProducts(), 'productId' => $productId,
            'recipe' => $productId ? $this->production->recipe($this->businessId(), (int) $productId) : collect(),
            'locations' => StockLocation::where('businessid', $this->businessId())->where('is_active', true)->orderByDesc('is_default')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'], 'qty' => ['required', 'numeric', 'gt:0'], 'extra_cost' => ['nullable', 'numeric', 'min:0'],
            'location_id' => ['nullable', 'integer', Rule::exists('stock_locations', 'id')->where('businessid', $this->businessId())],
            'use_recipe' => ['nullable', 'boolean'], 'materials' => ['nullable', 'array'], 'materials.*' => ['nullable', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string', 'max:500'],
        ]);
        $materials = ($data['use_recipe'] ?? false) ? null : array_filter($data['materials'] ?? [], fn ($q) => (float) $q > 0);

        return $this->attempt(fn () => $this->production->run($this->businessId(), (int) $data['product_id'], (float) $data['qty'], $request->user(),
            $materials ?: null, (float) ($data['extra_cost'] ?? 0), $data['location_id'] ?? null, $data['remarks'] ?? null),
            fn ($run) => __('Production :v1 posted: :v2 units at :v3 each.', ['v1' => $run->productionid, 'v2' => $run->qnty, 'v3' => number_format((float)$run->unit_cost,2)]), fn ($run) => route('ops.production.show', $run->id));
    }

    public function show(string $run)
    {
        $r = Production::with('product', 'user')->where('businessid', $this->businessId())->findOrFail($run);

        return view('operations.production.show', ['run' => $r,
            'materials' => ProductionDetail::where('businessid', $r->businessid)->where('productionid', $r->productionid)->get()]);
    }

    public function cancel(Request $request, string $run)
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $r = Production::where('businessid', $this->businessId())->findOrFail($run);

        return $this->attempt(fn () => $this->production->cancel($r, $request->user(), $data['reason']), __('Production :v1 cancelled; stock restored.', ['v1' => $r->productionid]));
    }

    public function recipes(Request $request)
    {
        $bid = $this->businessId();

        return view('operations.production.recipes', [
            'recipes' => Ratio::with('material', 'product')->where('businessid', $bid)->where('type', Ratio::MATERIAL_TO_PRODUCT)->where('status', 'Active')
                ->orderBy('item2_id')->get()->groupBy('item2_id'),
            'products' => $this->stockProducts(),
        ]);
    }

    public function saveRecipe(Request $request)
    {
        $data = $request->validate(['product_id' => ['required', 'integer'], 'material_id' => ['required', 'integer'],
            'material_qty' => ['required', 'numeric', 'gt:0'], 'output_qty' => ['required', 'numeric', 'gt:0']]);

        return $this->attempt(fn () => $this->production->saveRecipeLine($this->businessId(), (int) $data['product_id'], (int) $data['material_id'],
            (float) $data['material_qty'], (float) $data['output_qty'], $request->user()), __('Recipe updated.'));
    }

    public function deleteRecipe(string $ratio)
    {
        Ratio::where('businessid', $this->businessId())->where('type', Ratio::MATERIAL_TO_PRODUCT)->findOrFail($ratio)->update(['status' => 'Inactive']);

        return back()->with('success', __('Material removed from the recipe.'));
    }
}
