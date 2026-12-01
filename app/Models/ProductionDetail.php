<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Legacy `prod_detail` table: materials consumed by a production run. */
class ProductionDetail extends Model
{
    use Concerns\BelongsToBusiness;

    protected $table = 'prod_detail';

    protected $fillable = ['businessid', 'userid', 'productionid', 'materialid', 'name', 'qnty', 'unit_cost', 'total_cost', 'ratioid', 'status'];

    public function material()
    {
        return $this->belongsTo(Product::class, 'materialid');
    }
}
