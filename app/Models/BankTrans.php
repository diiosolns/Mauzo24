<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BankTrans extends Model
{
    use \App\Models\Concerns\RecordsSyncTombstones;

    /** Phase 9: entity name used by the sync API and its tombstones. */
    public const SYNC_ENTITY = 'account_transactions';

    use \App\Models\Concerns\BelongsToBusiness;

    protected $table = 'bank_trans';

    protected $fillable = [
        'businessid', 'userid', 'accid', 'amount', 'type', 'remarks', 'status', 'transdate', 'created_at', 'updated_at', 'reference_type', 'reference_id', 'transfer_group', 'reconciliation_id', 'balance_after', 'reversed_by', 'reversed_at', 'category'];

    public function account()
    {
        return $this->belongsTo(BankInfo::class, 'accid');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'userid', 'id');
    }

    public function business()
    {
        return $this->belongsTo(Business::class, 'businessid', 'businessid');
    }

    // CRUD Functions
    public function createBankTransaction($data)
    {
        return $this->create($data);
    }

    public function updateBankTransaction($id, $data)
    {
        return $this->where('id', $id)->update($data);
    }

    public function deleteBankTransaction($id)
    {
        return $this->where('id', $id)->delete();
    }

    /** Phase 5: account entries that count (reversed entries stay for audit). */
    public function scopeCountable($query)
    {
        return $query->where(fn ($q) => $q->whereNull($this->qualifyColumn('status'))->orWhere($this->qualifyColumn('status'), '!=', 'Reversed'));
    }
}
