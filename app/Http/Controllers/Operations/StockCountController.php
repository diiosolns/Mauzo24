<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Operations\StockCount;
use App\Models\Operations\StockLocation;
use App\Models\Product;
use App\Services\Inventory\InventoryOperations;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Stock takes: snapshot → enter counted quantities → post differences as adjustments. */
class StockCountController extends Controller
{
    use Concerns;

    public function __construct(private InventoryOperations $inventory) {}

    private function count(string $id): StockCount
    {
        return StockCount::with('lines.product', 'location', 'user')->where('businessid', $this->businessId())->findOrFail($id);
    }

    public function index()
    {
        $bid = $this->businessId();

        return view('operations.stock.counts', [
            'counts' => StockCount::with('location', 'user')->withCount('lines')->where('businessid', $bid)->latest('id')->paginate(25),
            'locations' => StockLocation::where('businessid', $bid)->where('is_active', true)->get(),
            'categories' => Product::where('businessid', $bid)->whereNotNull('type')->distinct()->orderBy('type')->pluck('type'),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['location_id' => ['nullable', 'integer', Rule::exists('stock_locations', 'id')->where('businessid', $this->businessId())],
            'category' => ['nullable', 'string', 'max:100'], 'notes' => ['nullable', 'string', 'max:500']]);

        return $this->attempt(fn () => $this->inventory->startCount($this->businessId(), $data['location_id'] ?? null, $data['category'] ?? null, $request->user(), $data['notes'] ?? null),
            fn ($c) => __('Stock count :v1 started with :v2 products.', ['v1' => $c->reference, 'v2' => $c->lines->count()]), fn ($c) => route('ops.counts.show', $c->id));
    }

    public function show(string $count)
    {
        return view('operations.stock.count-show', ['count' => $this->count($count)]);
    }

    public function update(Request $request, string $count)
    {
        $c = $this->count($count);
        $data = $request->validate(['counted' => ['array'], 'counted.*' => ['nullable', 'numeric', 'min:0']]);

        return $this->attempt(fn () => $this->inventory->saveCounts($c, $data['counted'] ?? []), __('Counts saved.'));
    }

    public function post(Request $request, string $count)
    {
        $c = $this->count($count);
        if ($request->has('counted')) {
            $this->inventory->saveCounts($c, (array) $request->input('counted'));
        }

        return $this->attempt(fn () => $this->inventory->postCount($c->fresh('lines'), $request->user()),
            fn ($r) => __('Stock count posted: :v1 adjustment(s), gain :v2, loss :v3.', ['v1' => $r['lines'], 'v2' => number_format($r['gain'],2), 'v3' => number_format($r['loss'],2)]));
    }

    public function cancel(string $count)
    {
        $c = $this->count($count);

        return $this->attempt(fn () => $this->inventory->cancelCount($c), __('Stock count cancelled.'));
    }
}
