<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WakalaInfo extends Model
{
    use \App\Models\Concerns\RecordsSyncTombstones;

    /** Phase 9: entity name used by the sync API and its tombstones. */
    public const SYNC_ENTITY = 'wakala_agents';

    use \App\Models\Concerns\BelongsToBusiness;

    use HasFactory;

    protected $table = 'wakala_info';

    protected $fillable = [
        'businessid',
        'userid',
        'operator',
        'agentno',
        'agentname',
        'capital',
        'balance',
        'service',
        'remarks',
        'status',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'updated_at' => 'datetime',
    ];

    // Relationship with User
    public function user()
    {
        return $this->belongsTo(User::class, 'userid');
    }

    // Relationship with Business
    public function business()
    {
        return $this->belongsTo(Business::class, 'businessid', 'businessid'); 
    }
}
