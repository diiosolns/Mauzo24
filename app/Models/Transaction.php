<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Transaction extends Model
{
    use \App\Models\Concerns\RecordsSyncTombstones;

    /** Phase 9: entity name used by the sync API and its tombstones. */
    public const SYNC_ENTITY = 'sales';

    use \App\Models\Concerns\BelongsToBusiness;

    protected $table = 'transactions';

    protected $fillable = [
        'businessid', 'transid', 'transname', 'qnty', 'unit',
        'amounttotal', 'amountpaid', 'tax', 'itemid', 'productid',
        'userid', 'customerid', 'type', 'category', 'payment', 'payment_method',
        'approval', 'delivery', 'remarks', 'status', 'transdate', 'duedate', 'discount', 'reference_transid', 'external_ref', 'source', 'location_id', 'approved_by', 'approved_at', 'cancelled_by', 'cancelled_at', 'cancel_reason'];

    // Relationship: Transaction belongs to a User
    public function user()
    {
        return $this->belongsTo(User::class, 'userid', 'id');
    }

    // Relationship: Transaction belongs to a Product
    public function product()
    {
        return $this->belongsTo(Product::class, 'productid', 'id');
    }

    // Relationship: Transaction belongs to a Business
    public function business()
    {
        return $this->belongsTo(Business::class, 'businessid', 'businessid');
    }

    // Relationship: Transaction has many Transaction Details
    public function transactionDetails()
    {
        return $this->hasMany(TransactionDetail::class, 'transid', 'transid');
    }

    /**
     * Phase 5: documents that count in lists and totals — excludes sales/bills that are
     * cancelled, rejected or still awaiting approval (they stay in the table for audit).
     */
    public function scopeCountable($query)
    {
        return $query->where(fn ($q) => $q->whereNull($this->qualifyColumn('status'))
            ->orWhereNotIn($this->qualifyColumn('status'), ['Cancelled', 'Rejected', 'Pending', 'Reversed', 'Void', 'Deleted']));
    }
}
