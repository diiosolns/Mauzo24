<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Dropdown extends Model
{
    use \App\Models\Concerns\RecordsSyncTombstones;

    /** Phase 9: entity name used by the sync API and its tombstones. */
    public const SYNC_ENTITY = 'categories';

    use \App\Models\Concerns\BelongsToBusiness;

    protected $table = 'dropdown';
    
    protected $fillable = [
        'businessid', 'userid', 'keyword', 'rate', 'cat', 'remarks'
    ];

    public function business() {
        return $this->belongsTo(Business::class, 'businessid', 'businessid');
    }

    public function user() {
        return $this->belongsTo(User::class, 'userid');
    }
}
