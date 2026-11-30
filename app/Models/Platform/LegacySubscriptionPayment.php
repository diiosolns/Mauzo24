<?php

namespace App\Models\Platform;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Read-only access to the legacy `subscription_payment` table (pre-Phase 2).
 * Columns are kept exactly as in production (note `expcreated_at`).
 */
class LegacySubscriptionPayment extends Model
{
    protected $table = 'subscription_payment';

    protected $guarded = ['*'];

    public function user()
    {
        return $this->belongsTo(User::class, 'userid');
    }

    public function isPaid(): bool
    {
        return strcasecmp((string) $this->paid, 'Yes') === 0;
    }
}
