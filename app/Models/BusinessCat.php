<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessCategory extends Model
{
    protected $table = 'business_cat';

    protected $fillable = [
        'typeid', 'category', 'sub_category', 'remarks', 'status'
    ];

    // Relationship: BusinessCategory belongs to a BusinessType
    public function businessType()
    {
        return $this->belongsTo(BusinessType::class, 'typeid', 'id');
    }
}
