<?php

namespace App\Services\Operations;

use App\Models\Operations\BusinessSetting;

/** Per-business operational settings with typed defaults from config/operations.php. */
class BusinessSettings
{
    private array $cache = [];

    public function get(string $businessid, string $key, mixed $default = null): mixed
    {
        $all = $this->all($businessid);

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    /** @return array<string, mixed> */
    public function all(string $businessid): array
    {
        if (isset($this->cache[$businessid])) {
            return $this->cache[$businessid];
        }
        $values = config('operations.defaults');
        foreach (BusinessSetting::where('businessid', $businessid)->pluck('value', 'key') as $key => $value) {
            if (array_key_exists($key, $values)) {
                $values[$key] = $this->cast($key, $value);
            }
        }

        return $this->cache[$businessid] = $values;
    }

    public function set(string $businessid, array $values, ?int $userId = null): void
    {
        foreach ($values as $key => $value) {
            if (! array_key_exists($key, config('operations.defaults'))) {
                continue;
            }
            BusinessSetting::updateOrCreate(['businessid' => $businessid, 'key' => $key],
                ['value' => is_bool($value) ? ($value ? '1' : '0') : (string) $value, 'updated_by' => $userId]);
        }
        unset($this->cache[$businessid]);
    }

    private function cast(string $key, ?string $value): mixed
    {
        return match (config('operations.casts.'.$key)) {
            'bool' => in_array($value, ['1', 'true', 'on', 'yes'], true),
            'float' => (float) $value,
            'int' => (int) $value,
            default => $value,
        };
    }

    public function forget(): void
    {
        $this->cache = [];
    }
}
