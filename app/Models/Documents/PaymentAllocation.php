<?php

namespace App\Models\Documents;

use App\Models\Operations\TransactionPayment;
use Illuminate\Database\Eloquent\Model;

/** Links a payment receipt to the transaction_payments rows it covers and the invoices they settle. */
class PaymentAllocation extends Model
{
    protected $table = 'payment_allocations';

    protected $fillable = ['businessid', 'receipt_document_id', 'transaction_payment_id', 'invoice_document_id', 'transid', 'amount'];

    protected $casts = ['amount' => 'float'];

    public function payment()
    {
        return $this->belongsTo(TransactionPayment::class, 'transaction_payment_id');
    }

    public function receipt()
    {
        return $this->belongsTo(Document::class, 'receipt_document_id');
    }

    public function invoice()
    {
        return $this->belongsTo(Document::class, 'invoice_document_id');
    }
}
