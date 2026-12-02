<?php

namespace App\Models\Platform;

use Illuminate\Database\Eloquent\Model;

/** A place where businesses pay their subscription (Lipa Namba, mobile money number, bank account). */
class PlatformPaymentAccount extends Model
{
    public const TYPES = ['lipa_namba' => 'Lipa Namba', 'mobile_money' => 'Mobile money number', 'bank' => 'Bank account'];

    protected $fillable = ['type', 'provider', 'account_name', 'account_number', 'branch', 'swift_code', 'instructions', 'sort_order', 'is_active', 'updated_by'];

    protected $casts = ['is_active' => 'boolean', 'sort_order' => 'integer'];

    public static function active()
    {
        return static::where('is_active', true)->orderBy('sort_order')->orderBy('id')->get();
    }

    public function typeLabel(): string
    {
        return __(self::TYPES[$this->type] ?? $this->type);
    }

    /** Matching option of the payment form (platform.payment_providers), if any. */
    public function formMethod(): string
    {
        return $this->type === 'bank' ? 'bank_transfer' : 'mobile_money';
    }
}
