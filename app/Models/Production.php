<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Legacy `production` table: one production run (output product, qty, total cost). Phase 5 adds the screens. */
class Production extends Model
{
    use Concerns\BelongsToBusiness;

    protected $table = 'production';

    protected $fillable = ['businessid', 'productionid', 'productid', 'userid', 'qnty', 'totalprice', 'remarks', 'approval', 'status',
        'productioncreated_at', 'location_id', 'unit_cost', 'posted_at', 'cancelled_at'];

    protected $casts = ['posted_at' => 'datetime', 'cancelled_at' => 'datetime'];

    public function product()
    {
        return $this->belongsTo(Product::class, 'productid');
    }

    public function materials()
    {
        return $this->hasMany(ProductionDetail::class, 'productionid', 'productionid')->where('prod_detail.businessid', $this->businessid);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'userid');
    }
}
