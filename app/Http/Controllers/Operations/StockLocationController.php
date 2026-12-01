<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Operations\StockLocation;
use App\Services\Inventory\StockLedger;
use Illuminate\Http\Request;

/** Branches / stock locations. The default location receives stock unless another is chosen. */
class StockLocationController extends Controller
{
    public function index(StockLedger $ledger)
    {
        $ledger->defaultLocation($this->businessId());
        $locations = StockLocation::where('businessid', $this->businessId())->orderByDesc('is_default')->orderBy('name')->get();
        $values = \App\Models\Operations\StockMovement::where('businessid', $this->businessId())
            ->selectRaw('location_id, SUM(quantity) AS qty, SUM(total_cost) AS value')->groupBy('location_id')->get()->keyBy('location_id');

        return view('operations.stock.locations', ['locations' => $locations, 'values' => $values,
            'defaultId' => $locations->firstWhere('is_default', true)?->id]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'code' => ['nullable', 'string', 'max:30'], 'address' => ['nullable', 'string', 'max:255']]);
        StockLocation::create($data + ['businessid' => $this->businessId(), 'is_active' => true, 'is_default' => false]);

        return back()->with('success', __('Location ":v1" added.', ['v1' => $data['name']]));
    }

    public function update(Request $request, string $location)
    {
        $loc = StockLocation::where('businessid', $this->businessId())->findOrFail($location);
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'code' => ['nullable', 'string', 'max:30'], 'address' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'], 'is_default' => ['nullable', 'boolean']]);
        if (! ($data['is_active'] ?? true) && $loc->is_default) {
            return back()->with('error', __('The default location cannot be deactivated.'));
        }
        if (! ($data['is_active'] ?? true) && abs((float) \App\Models\Operations\StockMovement::where('businessid', $loc->businessid)->where('location_id', $loc->id)->sum('quantity')) > 1e-9) {
            return back()->with('error', __('Transfer the stock out of :v1 before deactivating it.', ['v1' => $loc->name]));
        }
        if (! empty($data['is_default'])) {
            StockLocation::where('businessid', $loc->businessid)->update(['is_default' => false]);
        }
        $loc->update(['name' => $data['name'], 'code' => $data['code'] ?? null, 'address' => $data['address'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? true), 'is_default' => ! empty($data['is_default']) || $loc->is_default]);

        return back()->with('success', __('Location updated.'));
    }
}
