<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    use \App\Models\Concerns\RecordsSyncTombstones;

    /** Phase 9: entity name used by the sync API and its tombstones. */
    public const SYNC_ENTITY = 'products';

    use \App\Models\Concerns\BelongsToBusiness;

    protected $table = 'product';

    protected $fillable = [
        'barcode', 'businessid', 'name', 'type', 'qnty', 'unitprice',
        'totalprice', 'remarks', 'userid', 'approval', 'status', 'cat', 'reorder_level', 'selling_price', 'unit', 'variant_of', 'variant_label', 'track_batches', 'tax_exempt'];

    // Relationship: Product belongs to a Business
    public function business()
    {
        return $this->belongsTo(Business::class, 'businessid', 'businessid');
    }

    // Relationship: Product belongs to a User
    public function user()
    {
        return $this->belongsTo(User::class, 'userid', 'id');
    }
}
