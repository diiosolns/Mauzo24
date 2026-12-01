<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\Dropdown;
use App\Models\ItemFamily;
use App\Services\Audit\AuditLogger;
use App\Support\Api\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Phase 9 — categories:
 *   kind=product   product / service families (item_family; `cat` = Item | Service)
 *   kind=expense   expense reasons (dropdown, cat = Reason)
 *   kind=service   income services (dropdown, cat = Service)
 *   kind=income    other-income categories (dropdown, cat = Income)
 */
class CategoryController extends Controller
{
    use Concerns;

    private const DROPDOWN = ['expense' => 'Reason', 'service' => 'Service', 'income' => 'Income'];

    public function index(Request $request)
    {
        $kind = $request->validate(['kind' => ['nullable', Rule::in(['product', 'expense', 'service', 'income'])]])['kind'] ?? 'product';
        $bid = $this->businessId();
        if ($kind === 'product') {
            $rows = ItemFamily::where('businessid', $bid)->orderBy('type')->get()
                ->map(fn ($r) => ['id' => $r->id, 'kind' => 'product', 'name' => $r->type, 'applies_to' => $r->cat, 'updated_at' => optional($r->updated_at)->utc()->toIso8601ZuluString()]);
        } else {
            $rows = Dropdown::where('businessid', $bid)->where('cat', self::DROPDOWN[$kind])->orderBy('keyword')->get()
                ->map(fn ($r) => ['id' => $r->id, 'kind' => $kind, 'name' => $r->keyword, 'rate' => $r->rate !== null ? (float) $r->rate : null,
                    'remarks' => $r->remarks, 'updated_at' => optional($r->updated_at)->utc()->toIso8601ZuluString()]);
        }

        return ApiResponse::item($rows->values());
    }

    public function store(Request $request, AuditLogger $audit)
    {
        $bid = $this->businessId();
        $data = $request->validate([
            'kind' => ['required', Rule::in(['product', 'expense', 'service', 'income'])],
            'name' => ['required', 'string', 'max:100'],
            'applies_to' => ['nullable', Rule::in(['Item', 'Service'])],
            'rate' => ['nullable', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);
        if ($data['kind'] === 'product') {
            $this->requirePermission('inventory.adjust');
            $row = ItemFamily::firstOrCreate(['businessid' => $bid, 'type' => $data['name']], ['userid' => $request->user()->id, 'cat' => $data['applies_to'] ?? 'Item']);
            $out = ['id' => $row->id, 'kind' => 'product', 'name' => $row->type, 'applies_to' => $row->cat];
        } else {
            $this->requirePermission('settings.manage');
            $row = Dropdown::firstOrCreate(['businessid' => $bid, 'cat' => self::DROPDOWN[$data['kind']], 'keyword' => $data['name']],
                ['userid' => $request->user()->id, 'rate' => $data['rate'] ?? null, 'remarks' => $data['remarks'] ?? null]);
            $out = ['id' => $row->id, 'kind' => $data['kind'], 'name' => $row->keyword, 'rate' => $row->rate !== null ? (float) $row->rate : null];
        }
        if ($row->wasRecentlyCreated) {
            $audit->log('category.created', $row, new: $out, meta: ['via' => 'api']);
        }

        return ApiResponse::item($out, $row->wasRecentlyCreated ? 201 : 200);
    }
}
