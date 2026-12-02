<?php

namespace App\Http\Controllers;

use App\Models\Dropdown;
use App\Models\ItemFamily;
use App\Models\Product;
use App\Services\Audit\AuditLogger;
use App\Services\Inventory\ProductCatalog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth; // Import Carbon for date handling
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Milon\Barcode\Facades\DNS1DFacade;

// For barcode display in drade view

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    /** Products only (categories have their own page). Search, category filter, pagination and stock figures. */
    public function index(Request $request)
    {
        $bid = $this->businessId();
        $q = trim((string) $request->query('q', ''));
        $category = (string) $request->query('category', '');
        $kind = in_array($request->query('kind'), ['product', 'service'], true) ? $request->query('kind') : '';

        $base = Product::where('businessid', $bid)->where('status', 'Closed');
        $filtered = (clone $base)
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'like', "%{$q}%")->orWhere('barcode', 'like', "%{$q}%")))
            ->when($category === '__none', fn ($w) => $w->where(fn ($x) => $x->whereNull('type')->orWhere('type', '')))
            ->when($category !== '' && $category !== '__none', fn ($w) => $w->whereRaw('LOWER(TRIM(type)) = ?', [mb_strtolower(trim($category))]))
            ->when($kind === 'service', fn ($w) => $w->where('cat', 'Service'))
            ->when($kind === 'product', fn ($w) => $w->where(fn ($x) => $x->whereNull('cat')->orWhere('cat', '<>', 'Service')));

        $threshold = (float) config('analytics.low_stock_threshold', 5);
        $stats = (clone $base)->selectRaw(
            'COUNT(*) AS n, COALESCE(SUM(CASE WHEN qnty > 0 THEN qnty * unitprice ELSE 0 END), 0) AS value, '
            .'SUM(CASE WHEN (cat IS NULL OR cat <> \'Service\') AND qnty <= COALESCE(reorder_level, ?) THEN 1 ELSE 0 END) AS low',
            [$threshold])->first();

        $categories = ItemFamily::where('businessid', $bid)->where('cat', 'Product')->orderBy('type')->pluck('type')
            ->merge((clone $base)->whereNotNull('type')->where('type', '<>', '')->distinct()->pluck('type'))
            ->unique(fn ($t) => mb_strtolower(trim($t)))->sort(SORT_NATURAL | SORT_FLAG_CASE)->values();

        return view('backend.product.index', [
            'products' => $filtered->orderBy('name')->paginate(25)->withQueryString(),
            'categories' => $categories,
            'filters' => ['q' => $q, 'category' => $category, 'kind' => $kind],
            'stats' => ['count' => (int) $stats->n, 'value' => (float) $stats->value, 'low' => (int) $stats->low],
            'threshold' => $threshold,
        ]);
    }

    public function analytics() {}

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        // Get the logged-in user's businessid
        $businessId = $this->businessId();

        // Get items family categories
        $ItemFamily = ItemFamily::where('businessid', $businessId)
            ->whereIn('cat', ['Product'])
            ->orderBy('type', 'asc')
            ->get();

        // Get distinct product count per type with a limit of 10
        $distinctProductCountPerType = Product::select('type', DB::raw('count(distinct id) as product_count'))
            ->where('businessid', $businessId)
            ->whereIn('status', ['Closed'])
            ->groupBy('type')
            ->limit(8)
            ->get();

        // Pass the counts along with the data to the view
        return view('backend.product.add', [
            'distinctProductCountPerType' => $distinctProductCountPerType,
            'ItemFamily' => $ItemFamily,
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:100',
            'type' => 'required|string|max:20',
            'cat' => 'required|string|max:20',
            'remarks' => 'nullable|string',
            'qnty' => 'required|numeric|min:0',
            'unitprice' => 'required|numeric|min:0',
            'totalprice' => 'required|numeric|min:0',
            'reorder_level' => 'nullable|numeric|min:0',
            'selling_price' => 'nullable|numeric|min:0',
            'unit' => 'nullable|string|max:30',
            'variant_of' => ['nullable', 'integer', Rule::exists('product', 'id')->where('businessid', $this->businessId())],
            'variant_label' => 'nullable|string|max:100',
            'track_batches' => 'nullable|boolean',
            'tax_exempt' => 'nullable|boolean',
        ]);

        // Phase 9: shared with the API (plan limit, barcode, opening stock in the ledger).
        try {
            app(ProductCatalog::class)->create($this->businessId(), $request->only([
                'name', 'type', 'cat', 'qnty', 'unitprice', 'totalprice', 'reorder_level', 'selling_price', 'unit', 'variant_of', 'variant_label', 'remarks',
            ]) + ['track_batches' => $request->boolean('track_batches'), 'tax_exempt' => $request->boolean('tax_exempt')], $request->user());
        } catch (\RuntimeException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        } catch (\Exception $e) {
            return $this->failed($e);
        }

        return redirect()
            ->route('product.index')
            ->with('success', __('Item recorded successfully!'));
    }

    /**
     * Product details. A product id opens its stock card (details, stock, movements). Older links
     * passed a category name here; those open the product list filtered by that category.
     */
    public function show($id)
    {
        $businessId = $this->businessId();
        if (ctype_digit((string) $id) && ($product = Product::where('businessid', $businessId)->find((int) $id))) {
            return redirect()->route('ops.stock.card', $product->id);
        }
        abort_if(ctype_digit((string) $id), 404);

        return redirect()->route('product.index', ['category' => (string) $id]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        // Get the logged-in user's businessid
        $businessId = $this->businessId();

        // Get product details
        $Product = Product::where('businessid', $businessId)
            ->where('id', $id)
            ->firstOrFail();

        // Get items family categories
        $ItemFamily = ItemFamily::where('businessid', $businessId)
            ->whereIn('cat', ['Product'])
            ->orderBy('type', 'asc')
            ->get();

        // Get distinct product count per type with a limit of 10
        $distinctProductCountPerType = Product::select('type', DB::raw('count(distinct id) as product_count'))
            ->where('businessid', $businessId)
            ->whereIn('status', ['Closed'])
            ->groupBy('type')
            ->limit(8)
            ->get();

        // Pass the counts along with the data to the view
        return view('backend.product.edit', [
            'distinctProductCountPerType' => $distinctProductCountPerType,
            'ItemFamily' => $ItemFamily,
            'Product' => $Product,
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, $id)
    {
        // Validate the incoming data
        $request->validate([
            'name' => 'required|string|max:255',
            'type' => 'required|string|max:20',
            'cat' => 'required|string|max:20',
            'qnty' => 'required|integer|min:0',
            'unitprice' => 'required|numeric|min:0',
            'totalprice' => 'required|numeric|min:0',
            'reorder_level' => 'nullable|numeric|min:0',
            'selling_price' => 'nullable|numeric|min:0',
            'unit' => 'nullable|string|max:30',
            'variant_of' => ['nullable', 'integer', Rule::exists('product', 'id')->where('businessid', $this->businessId())],
            'variant_label' => 'nullable|string|max:100',
            'track_batches' => 'nullable|boolean',
            'tax_exempt' => 'nullable|boolean',
            'remarks' => 'nullable|string|max:500',
        ]);

        // Find the product by ID and check if it belongs to the user's business
        $product = Product::where('id', $id)
            ->where('businessid', $this->businessId())
            ->firstOrFail();

        // Update the product with the request data
        $old = $product->only(['name', 'type', 'cat', 'qnty', 'unitprice', 'totalprice', 'reorder_level', 'selling_price', 'unit', 'variant_of', 'variant_label', 'track_batches', 'tax_exempt']);

        $product->update([
            'name' => $request->input('name'),
            'type' => $request->input('type'),
            'cat' => $request->input('cat'), // was $request->input('type'): category overwritten with the item family
            'qnty' => $request->input('qnty'),
            'unitprice' => $request->input('unitprice'),
            'totalprice' => $request->input('totalprice'),
            'reorder_level' => $request->filled('reorder_level') ? $request->input('reorder_level') : null,
            'selling_price' => $request->filled('selling_price') ? $request->selling_price : null,
            'unit' => $request->input('unit') ?: null,
            'variant_of' => $request->input('variant_of') ?: null,
            'variant_label' => $request->input('variant_label') ?: null,
            'track_batches' => $request->boolean('track_batches'),
            'tax_exempt' => $request->boolean('tax_exempt'),
            'remarks' => $request->input('remarks'),
            'userid' => Auth::id(), // Optionally update the user ID if it represents the last user to modify
        ]);

        app(AuditLogger::class)->log('product.updated', $product, $old, $product->only(array_keys($old)));

        return redirect()->route('product.index')->with('success', __('Product updated successfully.'));
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        // Find the product by ID and check if it belongs to the user's business
        $product = Product::where('id', $id)
            ->where('businessid', $this->businessId())
            ->firstOrFail();

        // Attempt to delete the product
        $product->delete();

        // Redirect back with a success message
        return redirect()->route('product.index')->with('success', __('Product deleted successfully.'));
    }

    /**
     * Printable barcode labels for the active products.
     *
     * Barcodes are drawn as inline SVG (pure PHP). The PNG output of milon/barcode needs the GD
     * or Imagick extension and returns nothing without it, which showed as broken images on
     * servers where GD is not enabled. SVG also prints sharper on label printers.
     */
    public function printBarcodes()
    {
        $products = Product::where('businessid', $this->businessId())
            ->whereIn('status', ['Closed'])
            ->orderBy('name', 'asc')
            ->get(['id', 'name', 'barcode']);

        $labels = $products->map(function (Product $product) {
            $code = trim((string) $product->barcode);
            $svg = null;
            if ($code !== '') {
                try {
                    // Bars only: the code and the name are printed below as escaped text.
                    $svg = DNS1DFacade::getBarcodeSVG($code, 'C128', 1.4, 40, '#000', false, true);
                } catch (\Throwable $e) {
                    report($e);   // a code Code 128 cannot encode must not break the whole sheet
                }
            }

            return ['code' => $code, 'name' => (string) $product->name, 'svg' => $svg];
        });

        return view('backend.product.barcode_labels', ['labels' => $labels]);
    }
}
