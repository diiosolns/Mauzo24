<?php

namespace App\Models\Operations;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/**
 * One line of the IMMUTABLE stock ledger. Rows are written only by
 * App\Services\Inventory\StockLedger; corrections are new movements
 * (adjustments / reversals), never edits.
 */
class StockMovement extends Model
{
    use BelongsToBusiness;

    public const UPDATED_AT = null;

    protected $table = 'stock_movements';

    protected $fillable = ['businessid', 'product_id', 'location_id', 'batch_id', 'movement_type', 'quantity', 'unit_cost', 'total_cost',
        'qty_after', 'value_after', 'reference_type', 'reference_id', 'note', 'user_id'];

    protected $casts = ['quantity' => 'float', 'unit_cost' => 'float', 'total_cost' => 'float', 'qty_after' => 'float', 'value_after' => 'float', 'created_at' => 'datetime'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new LogicException('Stock movements are immutable; post a correcting movement instead.'));
        static::deleting(fn () => throw new LogicException('Stock movements are immutable; post a correcting movement instead.'));
    }

    public function product()
    {
        return $this->belongsTo(\App\Models\Product::class, 'product_id');
    }

    public function location()
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }

    public function batch()
    {
        return $this->belongsTo(StockBatch::class, 'batch_id');
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }
}
