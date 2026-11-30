<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Legacy\LegacyStatus;

class ProductController extends Controller
{
    public function index()
    {
        return response()->json(Product::forBusiness($this->businessId())->where('status', LegacyStatus::PRODUCT_ACTIVE)
            ->orderBy('name')->paginate(100, ['id', 'barcode', 'name', 'type', 'cat', 'qnty', 'unitprice']));
    }
}
