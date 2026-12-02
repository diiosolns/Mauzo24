<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    protected $table = 'audit_logs';

    /**
     * Phase 10: the audit trail is append-only. Entries cannot be changed or deleted through the
     * application (a model update / delete throws), so history cannot be rewritten by a bug or a
     * compromised account. Retention, if ever needed, is a database-level task for the owner.
     */
    protected static function booted(): void
    {
        static::updating(fn () => throw new \LogicException('Audit log entries are append-only.'));
        static::deleting(fn () => throw new \LogicException('Audit log entries are append-only.'));
    }

    public const UPDATED_AT = null;

    protected $fillable = [
        'businessid', 'user_id', 'event', 'auditable_type', 'auditable_id',
        'old_values', 'new_values', 'meta', 'ip_address', 'user_agent',
    ];

    protected $casts = [
        'old_values' => 'array',
        'new_values' => 'array',
        'meta' => 'array',
    ];
}
