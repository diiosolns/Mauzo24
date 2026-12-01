<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankInfo extends Model
{
    use \App\Models\Concerns\RecordsSyncTombstones;

    /** Phase 9: entity name used by the sync API and its tombstones. */
    public const SYNC_ENTITY = 'accounts';

    use \App\Models\Concerns\BelongsToBusiness;

    protected $table = 'bank_info';

    protected $fillable = [
        'businessid', 'userid', 'bank', 'accno', 'accname', 'balance', 'acctype', 'remarks', 'status', 'created_at', 'updated_at', 'kind', 'opening_balance', 'opening_date'];

    protected $casts = ['opening_date' => 'date', 'opening_balance' => 'float'];

    public function user()
    {
        return $this->belongsTo(User::class, 'userid', 'id');
    }

    public function business()
    {
        return $this->belongsTo(Business::class, 'businessid', 'businessid');
    }

    // CRUD Functions
    public function createBankInfo($data)
    {
        return $this->create($data);
    }

    public function updateBankInfo($id, $data)
    {
        return $this->where('id', $id)->update($data);
    }

    public function deleteBankInfo($id)
    {
        return $this->where('id', $id)->delete();
    }
}
