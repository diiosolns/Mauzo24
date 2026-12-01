<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\BusinessCategory;
use App\Models\BusinessType;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;

/** Business types (business_type) and categories (business_cat) — legacy tables. */
class CatalogController extends Controller
{
    public function __construct(private AuditLogger $audit) {}

    public function index()
    {
        $types = BusinessType::orderBy('type')->get();
        $usage = Business::selectRaw('type, COUNT(*) as n')->groupBy('type')->pluck('n', 'type');

        return view('platform.catalog.index', [
            'types' => $types,
            'usage' => $usage,
            'categories' => BusinessCategory::with('businessType')->orderBy('typeid')->orderBy('category')->get(),
        ]);
    }

    public function storeType(Request $request)
    {
        $data = $request->validate(['type' => 'required|string|max:200|unique:business_type,type', 'remarks' => 'nullable|string|max:1000', 'status' => 'required|in:Active,Inactive']);
        $type = BusinessType::create(['type' => $data['type'], 'remarks' => (string) ($data['remarks'] ?? ''), 'status' => $data['status']]);
        $this->audit->log('platform.catalog_type_created', $type, new: $type->toArray(), businessid: '');

        return back()->with('success', __('Business type added.'));
    }

    public function updateType(Request $request, BusinessType $type)
    {
        $data = $request->validate(['type' => 'required|string|max:200|unique:business_type,type,'.$type->id, 'remarks' => 'nullable|string|max:1000', 'status' => 'required|in:Active,Inactive']);
        $old = $type->toArray();
        $type->update(['type' => $data['type'], 'remarks' => (string) ($data['remarks'] ?? ''), 'status' => $data['status']]);
        $this->audit->log('platform.catalog_type_updated', $type, $old, $type->toArray(), businessid: '');

        return back()->with('success', __('Business type updated.'));
    }

    public function destroyType(BusinessType $type)
    {
        if (Business::where('type', $type->id)->exists() || BusinessCategory::where('typeid', $type->id)->exists()) {
            return back()->with('error', __('This type is used by businesses or categories. Set it Inactive instead.'));
        }
        $type->delete();
        $this->audit->log('platform.catalog_type_deleted', $type, $type->toArray(), businessid: '');

        return back()->with('success', __('Business type deleted.'));
    }

    public function storeCategory(Request $request)
    {
        $data = $this->validateCategory($request);
        $cat = BusinessCategory::create($data);
        $this->audit->log('platform.catalog_category_created', $cat, new: $cat->toArray(), businessid: '');

        return back()->with('success', __('Category added.'));
    }

    public function updateCategory(Request $request, BusinessCategory $category)
    {
        $old = $category->toArray();
        $category->update($this->validateCategory($request));
        $this->audit->log('platform.catalog_category_updated', $category, $old, $category->toArray(), businessid: '');

        return back()->with('success', __('Category updated.'));
    }

    public function destroyCategory(BusinessCategory $category)
    {
        $category->delete();
        $this->audit->log('platform.catalog_category_deleted', $category, $category->toArray(), businessid: '');

        return back()->with('success', __('Category deleted.'));
    }

    private function validateCategory(Request $request): array
    {
        $data = $request->validate([
            'typeid' => 'required|integer|exists:business_type,id',
            'category' => 'required|string|max:200',
            'sub_category' => 'nullable|string|max:200',
            'remarks' => 'nullable|string|max:1000',
            'status' => 'required|in:Active,Inactive',
        ]);
        $data['sub_category'] = (string) ($data['sub_category'] ?? '');
        $data['remarks'] = (string) ($data['remarks'] ?? '');

        return $data;
    }
}
