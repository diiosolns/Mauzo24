<?php

namespace App\Models\Operations;

use App\Models\Concerns\BelongsToBusiness;
use Illuminate\Database\Eloquent\Model;

class BusinessSetting extends Model
{
    use BelongsToBusiness;

    protected $table = 'business_settings';

    protected $fillable = ['businessid', 'key', 'value', 'updated_by'];
}
