<?php

namespace App\Models\Operations;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class GoodsReceipt extends Model
{
    use BelongsToBusiness;

    protected $table = 'goods_receipts';

    protected $fillable = ['businessid', 'grn_number', 'purchase_order_id', 'supplier_id', 'location_id', 'transid', 'supplier_invoice_no', 'received_date', 'total', 'notes', 'user_id'];

    protected $casts = ['received_date' => 'date', 'total' => 'float'];

    public function lines()
    {
        return $this->hasMany(GoodsReceiptLine::class);
    }

    public function order()
    {
        return $this->belongsTo(PurchaseOrder::class, 'purchase_order_id');
    }

    public function supplier()
    {
        return $this->belongsTo(\App\Models\Customer::class, 'supplier_id');
    }
}
