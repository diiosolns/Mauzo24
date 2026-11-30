<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessType extends Model
{
    protected $table = 'business_type';

    protected $fillable = [
        'type', 'remarks', 'status'
    ];

    // Relationship: BusinessType has many Categories
    public function categories()
    {
        return $this->hasMany(BusinessCategory::class, 'typeid', 'id');
    }
}
