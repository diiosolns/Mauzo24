<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ItemFamily extends Model
{
    use \App\Models\Concerns\RecordsSyncTombstones;

    /** Phase 9: entity name used by the sync API and its tombstones. */
    public const SYNC_ENTITY = 'item_categories';

    use \App\Models\Concerns\BelongsToBusiness;

    protected $table = 'item_family';
    
    protected $fillable = [
        'businessid', 'userid', 'type', 'cat'
    ];

    // Relationship: Product belongs to a User
    public function user()
    {
        return $this->belongsTo(User::class, 'userid', 'id');
    }

    // Relationship: Product belongs to a business
    public function business()
    {
        return $this->belongsTo(Business::class, 'businessid', 'businessid');
    }
}