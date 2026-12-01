<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Legacy `ratios` table, used as the bill of materials ("recipe") for production:
 * type 2 = material → product: item1_value of material item1_id per item2_value of product item2_id.
 */
class Ratio extends Model
{
    use Concerns\BelongsToBusiness;

    public const MATERIAL_TO_PRODUCT = 2;

    protected $table = 'ratios';

    protected $fillable = ['businessid', 'userid', 'name', 'item1_id', 'item2_id', 'item1_value', 'item2_value', 'ratio', 'remark', 'tbl', 'status', 'type'];

    public function material()
    {
        return $this->belongsTo(Product::class, 'item1_id');
    }

    public function product()
    {
        return $this->belongsTo(Product::class, 'item2_id');
    }

    /** Material quantity needed for one unit of output. */
    public function perUnit(): float
    {
        return (float) $this->item2_value > 0 ? (float) $this->item1_value / (float) $this->item2_value : 0.0;
    }
}
