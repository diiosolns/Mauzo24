<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Asset extends Model
{
    use \App\Models\Concerns\RecordsSyncTombstones;

    /** Phase 9: entity name used by the sync API and its tombstones. */
    public const SYNC_ENTITY = 'assets';

    use \App\Models\Concerns\BelongsToBusiness;

    protected $table = 'asset';

    protected $fillable = [
        'businessid', 'userid', 'name', 'buying_price', 'current_value', 'acquired_date',
        'condition', 'working_status', 'need_repair', 'qnty', 'remarks', 'status', 'created_at', 'updated_at', 'category', 'serial_no', 'location', 'useful_life_years', 'salvage_value', 'disposed_at', 'disposal_value', 'disposal_reason'];

    public function user()
    {
        return $this->belongsTo(User::class, 'userid', 'id');
    }

    public function business()
    {
        return $this->belongsTo(Business::class, 'businessid', 'businessid');
    }

    // CRUD Functions
    public function createAsset($data)
    {
        return $this->create($data);
    }

    public function updateAsset($id, $data)
    {
        return $this->where('id', $id)->update($data);
    }

    public function deleteAsset($id)
    {
        return $this->where('id', $id)->delete();
    }
}
