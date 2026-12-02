<?php

namespace App\Http\Controllers;

use App\Models\ItemFamily;
use App\Models\Product;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Product categories (legacy table item_family; a product stores its category name in product.type).
 */
class ItemFamilyController extends Controller
{
    public function index()
    {
        $bid = $this->businessId();
        $families = ItemFamily::where('businessid', $bid)->where('cat', 'Product')->orderBy('type')->get();

        // Active products per category name (case-insensitive match, like the legacy screens).
        $counts = Product::where('businessid', $bid)->where('status', 'Closed')
            ->selectRaw('LOWER(TRIM(COALESCE(type, \'\'))) AS k, COUNT(*) AS n, COALESCE(SUM(qnty * unitprice), 0) AS value')
            ->groupBy('k')->get()->keyBy('k');

        $rows = $families->map(fn ($f) => [
            'id' => $f->id, 'name' => $f->type, 'listed' => true,
            'products' => (int) ($counts[mb_strtolower(trim((string) $f->type))]->n ?? 0),
            'value' => (float) ($counts[mb_strtolower(trim((string) $f->type))]->value ?? 0),
        ]);
        // Names used by products but missing from the list (older data), so they can be added.
        $listed = $families->map(fn ($f) => mb_strtolower(trim((string) $f->type)))->all();
        $unlisted = Product::where('businessid', $bid)->where('status', 'Closed')
            ->whereNotNull('type')->where('type', '<>', '')->select('type')->distinct()->pluck('type')
            ->filter(fn ($t) => ! in_array(mb_strtolower(trim($t)), $listed, true))
            ->unique(fn ($t) => mb_strtolower(trim($t)))
            ->map(fn ($t) => ['id' => null, 'name' => $t, 'listed' => false,
                'products' => (int) ($counts[mb_strtolower(trim($t))]->n ?? 0), 'value' => (float) ($counts[mb_strtolower(trim($t))]->value ?? 0)]);

        return view('backend.product.categories', [
            'categories' => $rows->concat($unlisted)->sortBy(fn ($r) => mb_strtolower($r['name']))->values(),
            'uncategorised' => (int) ($counts['']->n ?? 0),
        ]);
    }

    public function create()
    {
        return redirect()->route('itemfamily.index');
    }

    public function store(Request $request, AuditLogger $audit)
    {
        $data = $request->validate(['type' => ['required', 'string', 'max:20']], [], ['type' => __('category')]);
        $name = trim($data['type']);
        $bid = $this->businessId();
        if ($this->exists($bid, $name)) {
            return back()->with('error', __('The category ":v1" already exists.', ['v1' => $name]));
        }
        $family = ItemFamily::create(['businessid' => $bid, 'userid' => auth()->id(), 'type' => $name, 'cat' => 'Product']);
        $audit->log('product_category.created', $family, new: ['type' => $name], businessid: $bid);

        return back()->with('success', __('Category ":v1" added.', ['v1' => $name]));
    }

    /** Rename a category; the products in it move with it. */
    public function update(Request $request, int $id, AuditLogger $audit)
    {
        $family = ItemFamily::forCurrentBusiness()->where('cat', 'Product')->findOrFail($id);
        $data = $request->validate(['type' => ['required', 'string', 'max:20']], [], ['type' => __('category')]);
        $new = trim($data['type']);
        $old = (string) $family->type;
        $bid = $this->businessId();
        if (mb_strtolower($new) !== mb_strtolower($old) && $this->exists($bid, $new)) {
            return back()->with('error', __('The category ":v1" already exists.', ['v1' => $new]));
        }
        $moved = DB::transaction(function () use ($family, $new, $old, $bid) {
            $family->update(['type' => $new]);

            return Product::where('businessid', $bid)->whereRaw('LOWER(TRIM(type)) = ?', [mb_strtolower(trim($old))])->update(['type' => $new]);
        });
        $audit->log('product_category.renamed', $family, old: ['type' => $old], new: ['type' => $new], meta: ['products' => $moved], businessid: $bid);

        return back()->with('success', __('Category renamed. :v1 product(s) updated.', ['v1' => $moved]));
    }

    public function destroy($id, AuditLogger $audit)
    {
        $family = ItemFamily::forCurrentBusiness()->findOrFail($id);
        $inUse = Product::where('businessid', $this->businessId())->where('status', 'Closed')
            ->whereRaw('LOWER(TRIM(type)) = ?', [mb_strtolower(trim((string) $family->type))])->count();
        if ($inUse > 0) {
            return back()->with('error', __('":v1" still has :v2 product(s). Move them to another category first.', ['v1' => $family->type, 'v2' => $inUse]));
        }
        $family->delete();
        $audit->log('product_category.deleted', $family, old: ['type' => $family->type], businessid: $this->businessId());

        return back()->with('success', __('Category deleted.'));
    }

    private function exists(string $bid, string $name): bool
    {
        return ItemFamily::where('businessid', $bid)->where('cat', 'Product')->whereRaw('LOWER(TRIM(type)) = ?', [mb_strtolower($name)])->exists();
    }
}
