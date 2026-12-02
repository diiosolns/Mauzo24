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
    public function index()
    {
        // Get the logged-in user's businessid
        $businessId = $this->businessId();

        // Get dropdowns for 'Reason' & 'Service' category
        $Dropdowns = Dropdown::where('businessid', $businessId)
            ->whereIn('cat', ['Reason', 'Service'])
            ->orderBy('keyword', 'asc')
            ->get();
        $dropdownCount = $Dropdowns->count(); // Count dropdowns

        // Get active products
        $Products = Product::where('businessid', $businessId)
            ->whereIn('status', ['Closed'])
            ->orderBy('name', 'asc')
            ->get();

        // Get distinct product count per type
        $distinctProductCountPerType = Product::select('type', DB::raw('count(distinct id) as product_count'))
            ->where('businessid', $businessId)
            ->whereIn('status', ['Closed'])
            ->groupBy('type')
            ->get();

        return view('backend.product.index', [
            'Products' => $Products,
            'productCount' => $Products->count(), // Count all products
            'Dropdowns' => $Dropdowns,
            'dropdownCount' => $dropdownCount,
            'distinctProductCountPerType' => $distinctProductCountPerType, // Pass distinct product count per type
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
     * Display the specified resource.
     */
    public function show($id)
    {
        // Get the logged-in user's businessid
        $businessId = $this->businessId();

        // Get dropdowns for 'Reason' & 'Service' category
        $Dropdowns = Dropdown::where('businessid', $businessId)
            ->whereIn('cat', ['Reason', 'Service']) // was where() with an array
            ->orderBy('keyword', 'asc')
            ->get();
        $dropdownCount = $Dropdowns->count(); // Count dropdowns

        // Get active products
        $Products = Product::where('businessid', $businessId)
            ->where('type', $id)
            ->orderBy('name', 'asc')
            ->get();

        // Get distinct product count per type
        $distinctProductCountPerType = Product::select('type', DB::raw('count(distinct id) as product_count'))
            ->where('businessid', $businessId)
            ->whereIn('status', ['Closed'])
            ->groupBy('type')
            ->get();

        return view('backend.product.index', [
            'Products' => $Products,
            'productCount' => $Products->count(), // Count all products
            'Dropdowns' => $Dropdowns,
            'dropdownCount' => $dropdownCount,
            'distinctProductCountPerType' => $distinctProductCountPerType, // Pass distinct product count per type
        ]);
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
