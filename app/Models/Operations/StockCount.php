<?php

namespace App\Models\Operations;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class StockCount extends Model
{
    use BelongsToBusiness;

    protected $table = 'stock_counts';

    protected $fillable = ['businessid', 'reference', 'location_id', 'status', 'notes', 'user_id', 'posted_by', 'posted_at'];

    protected $casts = ['posted_at' => 'datetime'];

    public function lines()
    {
        return $this->hasMany(StockCountLine::class);
    }

    public function location()
    {
        return $this->belongsTo(StockLocation::class, 'location_id');
    }

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }
}
