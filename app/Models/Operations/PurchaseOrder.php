<?php

namespace App\Models\Operations;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class PurchaseOrder extends Model
{
    use BelongsToBusiness;

    protected $table = 'purchase_orders';

    protected $fillable = ['businessid', 'po_number', 'supplier_id', 'location_id', 'status', 'order_date', 'expected_date', 'total', 'notes', 'user_id', 'approved_by', 'ordered_at', 'cancelled_at'];

    protected $casts = ['order_date' => 'date', 'expected_date' => 'date', 'ordered_at' => 'datetime', 'cancelled_at' => 'datetime', 'total' => 'float'];

    public function lines()
    {
        return $this->hasMany(PurchaseOrderLine::class);
    }

    public function receipts()
    {
        return $this->hasMany(GoodsReceipt::class);
    }

    public function supplier()
    {
        return $this->belongsTo(\App\Models\Customer::class, 'supplier_id');
    }

    public function location()
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }

    public function isOpen(): bool
    {
        return in_array($this->status, ['draft', 'ordered', 'partially_received'], true);
    }
}
