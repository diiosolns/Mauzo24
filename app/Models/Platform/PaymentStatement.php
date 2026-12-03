<?php

namespace App\Models\Platform;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** An uploaded provider statement (M-Pesa, bank…) used to reconcile subscription payments. */
class PaymentStatement extends Model
{
    protected $fillable = ['provider', 'filename', 'period_from', 'period_to', 'line_count', 'total_amount',
        'uploaded_by', 'confirmed_at', 'confirmed_by', 'verified_count'];

    protected $casts = ['period_from' => 'date', 'period_to' => 'date', 'total_amount' => 'decimal:2', 'confirmed_at' => 'datetime',
        'line_count' => 'integer', 'verified_count' => 'integer'];

    public function lines()
    {
        return $this->hasMany(PaymentStatementLine::class)->orderBy('line_no');
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function confirmer()
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    public function providerLabel(): string
    {
        return __(config('platform.payment_providers.'.$this->provider, $this->provider));
    }

    /** @return array<string, int> line count per status */
    public function counts(): array
    {
        return array_merge(array_fill_keys(array_keys(PaymentStatementLine::STATUSES), 0),
            $this->lines()->reorder()->groupBy('status')->selectRaw('status, COUNT(*) AS n')->pluck('n', 'status')->map(fn ($n) => (int) $n)->all());
    }
}
