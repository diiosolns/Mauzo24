<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BusinessType extends Model
{
    // Legacy table has no created_at/updated_at columns.
    public $timestamps = false;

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
