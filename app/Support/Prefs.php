<?php

namespace App\Support;

use App\Models\User;
use App\Models\UserPreference;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\Schema;

/**
 * The current user's interface preferences (language, theme, time zone,
 * date and number format) with application defaults. Resolved once per
 * request; used by views for dates, times and numbers.
 */
final class Prefs
{
    private static ?array $current = null;

    private static ?int $for = null;

    public static function reset(): void
    {
        self::$current = null;
        self::$for = null;
    }

    /** @return array{locale: string, theme: string, timezone: string, date_format: string, number_format: string} */
    public static function get(?User $user = null): array
    {
        $user ??= auth()->user();
        $id = $user?->id;
        if (self::$current !== null && self::$for === $id) {
            return self::$current;
        }
        $row = null;
        if ($user) {
            try {
                $row = UserPreference::where('user_id', $user->id)->first();
            } catch (\Throwable) {
                $row = null;   // table not migrated yet
            }
        }
        $locale = $row?->locale ?? (session()->isStarted() ? session('locale') : null) ?? config('preferences.default_locale', 'sw');

        self::$for = $id;

        return self::$current = [
            'locale' => array_key_exists((string) $locale, config('preferences.locales')) ? $locale : 'sw',
            'theme' => in_array($row?->theme, ['auto', 'light', 'dark'], true) ? $row->theme : config('preferences.default_theme', 'auto'),
            'timezone' => self::validTimezone($row?->timezone) ?? config('preferences.default_timezone', 'Africa/Dar_es_Salaam'),
            'date_format' => array_key_exists((string) $row?->date_format, config('preferences.date_formats')) ? $row->date_format : config('preferences.default_date_format'),
            'number_format' => array_key_exists((string) $row?->number_format, config('preferences.number_formats')) ? $row->number_format : config('preferences.default_number_format'),
        ];
    }

    public static function save(User $user, array $values): UserPreference
    {
        $pref = UserPreference::firstOrNew(['user_id' => $user->id]);
        $pref->fill(array_intersect_key($values, array_flip(['locale', 'theme', 'timezone', 'date_format', 'number_format'])))->save();
        self::reset();

        return $pref;
    }

    public static function validTimezone(?string $tz): ?string
    {
        return $tz && in_array($tz, \DateTimeZone::listIdentifiers(), true) ? $tz : null;
    }

    public static function tz(): string
    {
        return self::get()['timezone'];
    }

    public static function dateFormat(): string
    {
        return config('preferences.date_formats.'.self::get()['date_format'].'.0', 'd M Y');
    }

    public static function dateTimeFormat(): string
    {
        return config('preferences.date_formats.'.self::get()['date_format'].'.1', 'd M Y H:i');
    }

    /** A date (no time-zone shift: calendar dates are not moved across midnight). */
    /** Date in the user's format; null when there is no date (so `?? '—'` fallbacks keep working). */
    public static function date(mixed $value): ?string
    {
        $d = self::carbon($value);

        return $d ? $d->copy()->locale(app()->getLocale())->translatedFormat(self::dateFormat()) : null;
    }

    /**
     * Date and time in the user's format. Real timestamps (created_at, paid_at …) are stored in UTC and
     * converted to the user's time zone; pass $shift = false for values typed in local time (e.g. transdate).
     */
    public static function datetime(mixed $value, bool $shift = true): ?string
    {
        $d = self::carbon($value);
        if (! $d) {
            return null;
        }

        return ($shift ? $d->copy()->setTimezone(self::tz()) : $d->copy())->locale(app()->getLocale())->translatedFormat(self::dateTimeFormat());
    }

    /** @return array{0: string, 1: string} [decimal point, thousands separator] of the viewer's number format. */
    public static function separators(): array
    {
        $f = config('preferences.number_formats.'.self::get()['number_format'], ['.', ',']);

        return [$f[0] ?? '.', $f[1] ?? ','];
    }

    public static function number(mixed $value, int $decimals = 0, ?string $decimal = null, ?string $thousands = null): string
    {
        [$d, $t] = self::separators();

        return number_format((float) $value, $decimals, $decimal ?? $d, $thousands ?? $t);
    }

    public static function money(mixed $value, int $decimals = 2): string
    {
        return self::number($value, $decimals);
    }

    private static function carbon(mixed $value): ?CarbonInterface
    {
        if ($value instanceof CarbonInterface) {
            return $value;
        }
        if ($value instanceof \DateTimeInterface) {
            return \Carbon\Carbon::instance($value);
        }
        if ($value === null || $value === '' || str_starts_with((string) $value, '0000')) {
            return null;
        }
        try {
            return \Carbon\Carbon::parse((string) $value);
        } catch (\Throwable) {
            return null;
        }
    }
}
