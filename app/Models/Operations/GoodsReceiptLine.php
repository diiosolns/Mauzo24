<?php

namespace App\Models\Operations;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class GoodsReceiptLine extends Model
{
    use BelongsToBusiness;

    protected $table = 'goods_receipt_lines';

    protected $fillable = ['goods_receipt_id', 'purchase_order_line_id', 'product_id', 'qty', 'unit_cost', 'batch_no', 'expiry_date'];

    protected $casts = ['qty' => 'float', 'unit_cost' => 'float', 'expiry_date' => 'date'];

    public function product()
    {
        return $this->belongsTo(\App\Models\Product::class, 'product_id');
    }
}
