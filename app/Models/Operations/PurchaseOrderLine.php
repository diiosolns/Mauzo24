<?php

namespace App\Models\Operations;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrderLine extends Model
{
    use BelongsToBusiness;

    protected $table = 'purchase_order_lines';

    protected $fillable = ['purchase_order_id', 'product_id', 'description', 'qty_ordered', 'qty_received', 'unit_cost'];

    protected $casts = ['qty_ordered' => 'float', 'qty_received' => 'float', 'unit_cost' => 'float'];

    public function order()
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function product()
    {
        return $this->belongsTo(\App\Models\Product::class, 'product_id');
    }

    public function outstanding(): float
    {
        return max(0.0, round((float) $this->qty_ordered - (float) $this->qty_received, 4));
    }
}
