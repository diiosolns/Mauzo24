<?php

namespace App\Models\Documents;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/** Append-only issuance and status history. */
class DocumentEvent extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'document_events';

    protected $fillable = ['businessid', 'document_id', 'event', 'from_status', 'to_status', 'user_id', 'meta', 'ip'];

    protected $casts = ['meta' => 'array'];

    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Document events are append-only.'));
        static::deleting(fn () => throw new \LogicException('Document events are append-only.'));
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
