<?php

namespace App\Models\Operations;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class StockCountLine extends Model
{
    use BelongsToBusiness;

    protected $table = 'stock_count_lines';

    protected $fillable = ['stock_count_id', 'product_id', 'system_qty', 'counted_qty', 'unit_cost', 'note'];

    protected $casts = ['system_qty' => 'float', 'counted_qty' => 'float', 'unit_cost' => 'float'];

    public function product()
    {
        return $this->belongsTo(\App\Models\Product::class, 'product_id');
    }

    public function difference(): ?float
    {
        return $this->counted_qty === null ? null : round((float) $this->counted_qty - (float) $this->system_qty, 4);
    }
}
