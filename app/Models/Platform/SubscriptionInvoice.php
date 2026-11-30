<?php

namespace App\Models\Platform;

use App\Models\Business;
use Illuminate\Database\Eloquent\Model;

class SubscriptionInvoice extends Model
{
    protected $table = 'subscription_invoices';

    public const UNPAID = 'unpaid';
    public const PARTIAL = 'partially_paid';
    public const PAID = 'paid';
    public const VOID = 'void';
    public const REFUNDED = 'refunded';

    public const OUTSTANDING = [self::UNPAID, self::PARTIAL];

    protected $fillable = [
        'invoice_number', 'businessid', 'business_subscription_id', 'plan_id', 'billing_cycle', 'kind',
        'period_start', 'period_end', 'subtotal', 'credit', 'amount', 'amount_paid', 'currency', 'status',
        'issued_at', 'due_at', 'paid_at', 'legacy_subscription_payment_id', 'created_by', 'notes',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2', 'credit' => 'decimal:2', 'amount' => 'decimal:2', 'amount_paid' => 'decimal:2',
        'period_start' => 'datetime', 'period_end' => 'datetime', 'issued_at' => 'datetime',
        'due_at' => 'datetime', 'paid_at' => 'datetime',
    ];

    public function subscription()
    {
        return $this->belongsTo(BusinessSubscription::class, 'business_subscription_id');
    }

    public function plan()
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }

    public function business()
    {
        return $this->belongsTo(Business::class, 'businessid', 'businessid');
    }

    public function payments()
    {
        return $this->hasMany(PaymentTransaction::class, 'invoice_id');
    }

    public function balance(): float
    {
        return round(max(0, (float) $this->amount - (float) $this->amount_paid), 2);
    }

    public function isOutstanding(): bool
    {
        return in_array($this->status, self::OUTSTANDING, true);
    }
}
