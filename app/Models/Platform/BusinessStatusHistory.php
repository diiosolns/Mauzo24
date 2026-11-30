<?php

namespace App\Models\Platform;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class BusinessStatusHistory extends Model
{
    protected $table = 'business_status_history';

    public const UPDATED_AT = null;

    protected $fillable = ['businessid', 'from_status', 'to_status', 'reason', 'changed_by'];

    public function actor()
    {
        return $this->belongsTo(User::class, 'changed_by');
    }
}
