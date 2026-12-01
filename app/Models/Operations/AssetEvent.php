<?php

namespace App\Models\Operations;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class AssetEvent extends Model
{
    use BelongsToBusiness;

    protected $table = 'asset_events';

    protected $fillable = ['businessid', 'asset_id', 'event', 'amount', 'value_before', 'value_after', 'note', 'user_id', 'created_at'];

    protected $casts = ['created_at' => 'datetime'];

    public const UPDATED_AT = null;

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class, 'user_id');
    }
}
