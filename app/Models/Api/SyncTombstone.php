<?php

namespace App\Models\Api;

use Illuminate\Database\Eloquent\Model;

/** A deleted record, kept so offline devices can remove their copy during synchronisation. */
class SyncTombstone extends Model
{
    protected $table = 'sync_tombstones';

    public $timestamps = false;

    protected $fillable = ['businessid', 'entity', 'record_id', 'deleted_by', 'deleted_at'];

    protected $casts = ['deleted_at' => 'datetime'];
}
