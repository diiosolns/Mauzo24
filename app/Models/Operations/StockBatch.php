<?php

namespace App\Models\Operations;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class StockBatch extends Model
{
    use BelongsToBusiness;

    protected $table = 'stock_batches';

    protected $fillable = ['businessid', 'product_id', 'location_id', 'batch_no', 'expiry_date', 'qty_received', 'qty_remaining', 'unit_cost', 'received_at'];

    protected $casts = ['expiry_date' => 'date', 'received_at' => 'datetime', 'qty_received' => 'float', 'qty_remaining' => 'float', 'unit_cost' => 'float'];

    public function product()
    {
        return $this->belongsTo(\App\Models\Product::class, 'product_id');
    }

    public function location()
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }
}
