<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TransactionDetail extends Model
{
    use \App\Models\Concerns\BelongsToBusiness;

    protected $table = 'trans_detail';

    protected $fillable = [
        'businessid', 'userid', 'transid', 'itemid', 'name',
        'qnty', 'unit_cost', 'total_amount', 'material_cost',
        'profit_bex', 'type', 'status', 'transdate', 'unit_price', 'discount_amount', 'tax_amount', 'returned_qty', 'reference_line_id'];

    // Relationship: TransactionDetail belongs to a Transaction
    public function transaction()
    {
        return $this->belongsTo(Transaction::class, 'transid', 'transid');
    }

    // Relationship: Transaction belongs to a Product
    public function product()
    {
        return $this->belongsTo(Product::class, 'itemid', 'id');
    }

    // Relationship: TransactionDetail belongs to a Business
    public function business()
    {
        return $this->belongsTo(Business::class, 'businessid', 'businessid');
    }
}
