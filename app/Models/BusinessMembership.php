<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Row of the `business_user` membership table (added in Phase 1).
 * Keys on the legacy string identifier `businessid`.
 */
class BusinessMembership extends Model
{
    protected $table = 'business_user';

    protected $fillable = ['businessid', 'user_id', 'role', 'status', 'source'];

    public const STATUS_ACTIVE = 'Active';

    public function business()
    {
        return $this->belongsTo(Business::class, 'businessid', 'businessid');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'id');
    }

    public function scopeActive($query)
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }
}
