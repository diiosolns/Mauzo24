<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\ProductRequest;
use App\Http\Resources\Api\ProductResource;
use App\Models\Product;
use App\Services\Audit\AuditLogger;
use App\Services\Inventory\ProductCatalog;
use App\Support\Api\ApiResponse;
use App\Support\Api\ListQuery;
use App\Support\Legacy\LegacyStatus;
use Illuminate\Http\Request;

/** Phase 9 — products and services. Quantities change only through stock operations. */
class ProductController extends Controller
{
    use Concerns;

    public function index(Request $request)
    {
        $q = Product::forBusiness($this->businessId());
        if (! $request->has('filter.status') && ! $request->boolean('include_inactive')) {
            $q->where('status', LegacyStatus::PRODUCT_ACTIVE);   // same default as the original /api/v1/products
        }
        if ($request->boolean('low_stock')) {
            $q->whereRaw('COALESCE(qnty, 0) <= COALESCE(reorder_level, ?)', [(float) config('analytics.low_stock_threshold', 5)])->where('cat', '!=', 'Service');
        }
        ListQuery::apply($request, $q, ['name', 'barcode', 'type'], ['name' => 'name', 'qnty' => 'qnty', 'selling_price' => 'selling_price',
            'created_at' => 'created_at', 'updated_at' => 'updated_at'], ['cat' => 'cat', 'type' => 'type', 'status' => 'status', 'barcode' => 'barcode'], 'name');
        // Original /api/v1/products returned 100 per page: keep that default.
        if (! $request->has('per_page')) {
            $request->query->set('per_page', 100);
        }

        return ApiResponse::list(ListQuery::paginate($request, $q), ProductResource::class);
    }

    public function show(int $id)
    {
        return ApiResponse::item(new ProductResource(Product::forBusiness($this->businessId())->findOrFail($id)));
    }

    public function store(ProductRequest $request, ProductCatalog $catalog)
    {
        $product = $this->domain(fn () => $catalog->create($this->businessId(), $request->validated(), $request->user()));

        return $this->created(new ProductResource($product->fresh()));
    }

    public function update(ProductRequest $request, int $id, ProductCatalog $catalog)
    {
        $product = Product::forBusiness($this->businessId())->findOrFail($id);
        $this->guardConflict($request, $product->updated_at, fn () => (new ProductResource($product))->resolve($request));
        $catalog->update($product, $request->validated());

        return ApiResponse::item(new ProductResource($product->fresh()));
    }

    public function destroy(int $id, AuditLogger $audit)
    {
        $product = Product::forBusiness($this->businessId())->findOrFail($id);
        $used = \App\Models\Operations\StockMovement::where('businessid', $this->businessId())->where('product_id', $product->id)
            ->where('movement_type', '!=', 'opening')->exists()
            || \App\Models\TransactionDetail::where('businessid', $this->businessId())->where('itemid', $product->id)->exists();
        if ($used) {
            return ApiResponse::error('in_use', __('This product has stock movements or sales and cannot be deleted. Set it inactive instead.'), 409);
        }
        $audit->log('product.deleted', $product, old: $product->only(['name', 'barcode', 'qnty']), meta: ['via' => 'api']);
        $product->delete();

        return ApiResponse::message(__('Product deleted successfully.'));
    }
}
