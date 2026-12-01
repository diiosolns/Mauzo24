<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    use \App\Models\Concerns\RecordsSyncTombstones;

    /** Phase 9: entity name used by the sync API and its tombstones. */
    public const SYNC_ENTITY = 'expenses';

    use \App\Models\Concerns\BelongsToBusiness;

    protected $table = 'expenses';

    protected $fillable = [
        'businessid', 'category', 'orderno', 'userid', 'itemid',
        'expensename', 'qnty', 'unit', 'amount', 'remarks',
        'approval', 'expdate', 'status', 'account_id', 'recurring_expense_id', 'reversed_by', 'reversed_at', 'reversal_reason', 'approved_by'];

    // Relationship: Expense belongs to a User
    public function user()
    {
        return $this->belongsTo(User::class, 'userid', 'id');
    }

    // Relationship: Expense belongs to a Business
    public function business()
    {
        return $this->belongsTo(Business::class, 'businessid', 'businessid');
    }

    // Relationship: Expense belongs to a Dropdown
    public function dropdown()
    {
        return $this->belongsTo(Dropdown::class, 'category', 'id');
    }

    /** Phase 5: expenses that count (reversed expenses stay in the table for audit). */
    public function scopeCountable($query)
    {
        return $query->where(fn ($q) => $q->whereNull($this->qualifyColumn('status'))->orWhere($this->qualifyColumn('status'), '!=', 'Reversed'));
    }
}
