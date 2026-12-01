<?php

namespace App\Models\Operations;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class StockLocation extends Model
{
    use BelongsToBusiness;

    protected $table = 'stock_locations';

    protected $fillable = ['businessid', 'name', 'code', 'address', 'is_default', 'is_active'];

    protected $casts = ['is_default' => 'boolean', 'is_active' => 'boolean'];
}
