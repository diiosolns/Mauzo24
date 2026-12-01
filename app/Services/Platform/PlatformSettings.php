<?php

namespace App\Services\Platform;

use App\Models\Platform\PlatformSetting;
use Illuminate\Support\Facades\Schema;

/**
 * Key/value platform settings with typed defaults from config('platform.settings').
 */
class PlatformSettings
{
    private ?array $values = null;

    public function all(): array
    {
        if ($this->values === null) {
            $stored = Schema::hasTable('platform_settings')
                ? PlatformSetting::pluck('value', 'key')->all()
                : [];
            $this->values = [];
            foreach (config('platform.settings') as $key => $default) {
                $this->values[$key] = array_key_exists($key, $stored) ? $this->cast($key, $stored[$key]) : $default;
            }
        }

        return $this->values;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $this->all()[$key] ?? $default;
    }

    public function bool(string $key): bool
    {
        return (bool) $this->get($key);
    }

    public function int(string $key): int
    {
        return (int) $this->get($key);
    }

    public function set(string $key, mixed $value, ?int $actorId = null): void
    {
        if (! array_key_exists($key, config('platform.settings'))) {
            throw new \InvalidArgumentException(__('Unknown setting [:v1].', ['v1' => $key]));
        }
        $stored = is_bool($value) ? ($value ? '1' : '0') : (string) $value;
        PlatformSetting::updateOrCreate(['key' => $key], ['value' => $stored, 'updated_by' => $actorId]);
        $this->values = null;
    }

    private function cast(string $key, ?string $value): mixed
    {
        if (in_array($key, config('platform.boolean_settings', []), true)) {
            return $value === '1' || $value === 'true';
        }
        if (in_array($key, config('platform.integer_settings', []), true)) {
            return (int) $value;
        }

        return (string) $value;
    }

    public function flush(): void
    {
        $this->values = null;
    }
}
