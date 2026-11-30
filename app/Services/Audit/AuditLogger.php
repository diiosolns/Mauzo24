<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Append-only audit trail. Writing an audit entry must never break the
 * business operation, so failures are reported to the application log instead.
 */
class AuditLogger
{
    private const MASKED = ['password', 'password_confirmation', 'remember_token', 'token', '_token'];

    public function log(
        string $event,
        Model|string|null $subject = null,
        array $old = [],
        array $new = [],
        array $meta = [],
        ?string $businessid = null,
        ?int $userId = null,
    ): void {
        try {
            $request = app()->bound('request') ? request() : null;
            $user = Auth::user();

            [$type, $id] = match (true) {
                $subject instanceof Model => [$subject::class, (string) $subject->getKey()],
                is_string($subject) => [$subject, null],
                default => [null, null],
            };

            AuditLog::create([
                'businessid' => $businessid ?? $user?->businessid,
                'user_id' => $userId ?? $user?->getAuthIdentifier(),
                'event' => $event,
                'auditable_type' => $type,
                'auditable_id' => $id,
                'old_values' => $this->clean($old) ?: null,
                'new_values' => $this->clean($new) ?: null,
                'meta' => $meta ?: null,
                'ip_address' => $request?->ip(),
                'user_agent' => $request ? substr((string) $request->userAgent(), 0, 255) : null,
            ]);
        } catch (Throwable $e) {
            Log::warning('Audit log write failed', ['event' => $event, 'error' => $e->getMessage()]);
        }
    }

    private function clean(array $values): array
    {
        foreach (self::MASKED as $key) {
            if (Arr::has($values, $key)) {
                $values[$key] = '***';
            }
        }

        return $values;
    }
}
