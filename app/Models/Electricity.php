<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Electricity extends Model
{
    use \App\Models\Concerns\RecordsSyncTombstones;

    /** Phase 9: entity name used by the sync API and its tombstones. */
    public const SYNC_ENTITY = 'meters';

    use \App\Models\Concerns\BelongsToBusiness;

    protected $table = 'electricity';
    
    protected $fillable = [
        'businessid', 'userid', 'meter_no', 'meter_name', 'type', 'phase', 
        'accumulative_units', 'remarks', 'status'
    ];

    public function business() {
        return $this->belongsTo(Business::class, 'businessid', 'businessid');
    }

    public function user() {
        return $this->belongsTo(User::class, 'userid');
    }
}
