<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\Asset;
use App\Models\Operations\AssetEvent;
use App\Models\Operations\Attachment;
use App\Services\Specialized\AssetService;
use Illuminate\Http\Request;

/** Asset detail: edit, depreciation, revaluation, disposal, history. */
class AssetOpsController extends Controller
{
    use Concerns;

    public function __construct(private AssetService $assets) {}

    private function asset(string $id): Asset
    {
        return Asset::where('businessid', $this->businessId())->findOrFail($id);
    }

    public function show(string $asset)
    {
        $a = $this->asset($asset);

        return view('operations.assets.show', ['asset' => $a, 'cost' => AssetService::cost($a), 'book' => AssetService::bookValue($a),
            'straightLine' => AssetService::depreciatedValue($a), 'events' => AssetEvent::with('user')->where('businessid', $a->businessid)->where('asset_id', $a->id)->latest('id')->get(),
            'attachments' => Attachment::where('businessid', $a->businessid)->where('attachable_type', 'asset')->where('attachable_id', (string) $a->id)->get(),
            'accounts' => $this->accounts()]);
    }

    public function update(Request $request, string $asset)
    {
        $a = $this->asset($asset);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:200'], 'category' => ['nullable', 'string', 'max:100'], 'serial_no' => ['nullable', 'string', 'max:100'],
            'location' => ['nullable', 'string', 'max:150'], 'buying_price' => ['required', 'numeric', 'min:0'], 'acquired_date' => ['required', 'date'],
            'qnty' => ['required', 'integer', 'min:1'], 'condition' => ['required', 'in:New,Old'], 'working_status' => ['required', 'in:Working,Not working'],
            'need_repair' => ['required', 'in:Yes,No'], 'useful_life_years' => ['nullable', 'numeric', 'gt:0', 'max:100'], 'salvage_value' => ['nullable', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ]);
        $old = $a->only(array_keys($data));
        $a->update(array_merge($data, ['buying_price' => (string) $data['buying_price'], 'acquired_date' => $data['acquired_date']]));
        app(\App\Services\Audit\AuditLogger::class)->log('asset.updated', $a, $old, $a->only(array_keys($data)));

        return back()->with('success', __('Asset updated.'));
    }

    public function depreciate(Request $request, string $asset)
    {
        $a = $this->asset($asset);

        return $this->attempt(fn () => $this->assets->depreciate($a, $request->user()), fn ($e) => __('Book value set to :v1 (straight-line).', ['v1' => number_format($e->value_after,2)]));
    }

    public function revalue(Request $request, string $asset)
    {
        $a = $this->asset($asset);
        $data = $request->validate(['value' => ['required', 'numeric', 'min:0'], 'note' => ['required', 'string', 'max:500']]);

        return $this->attempt(fn () => $this->assets->revalue($a, (float) $data['value'], $data['note'], $request->user()), __('Asset revalued.'));
    }

    public function dispose(Request $request, string $asset)
    {
        $a = $this->asset($asset);
        $data = $request->validate(['proceeds' => ['required', 'numeric', 'min:0'], 'reason' => ['required', 'string', 'max:500'],
            'account_id' => $this->accountRule(), 'date' => ['nullable', 'date']]);

        return $this->attempt(fn () => $this->assets->dispose($a, (float) $data['proceeds'], $data['reason'], $request->user(), $data['account_id'] ?? null, $data['date'] ?? null),
            fn ($e) => __('Asset disposed: :v1.', ['v1' => $e->note]));
    }
}
