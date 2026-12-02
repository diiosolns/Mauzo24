<?php

namespace App\Support\Marketing;

use App\Services\Platform\PlatformSettings;

/**
 * Contact details for the public marketing site.
 *
 * Values entered in Platform → Settings (Support contacts, Platform name) win; anything left
 * blank there falls back to config/marketing.php (and its MAUZO_CONTACT_* .env values).
 */
class Contact
{
    public static function details(): array
    {
        $m = config('marketing');
        try {
            $s = app(PlatformSettings::class)->all();
        } catch (\Throwable $e) {
            report($e);   // the public site must render even if settings cannot be read
            $s = [];
        }
        $pick = fn (string $key, $fallback) => trim((string) ($s[$key] ?? '')) !== '' ? trim((string) $s[$key]) : $fallback;

        $phone = $pick('support.phone', $m['phone']);
        $whatsappSource = $pick('support.whatsapp', trim((string) ($s['support.phone'] ?? '')) !== '' ? $phone : $m['whatsapp']);

        return array_merge($m, [
            'company' => $pick('branding.platform_name', $m['company']),
            'phone' => $phone,
            'whatsapp' => self::waNumber($whatsappSource) ?? $m['whatsapp'],
            'email' => $pick('support.email', $m['email']),
            'location' => $pick('support.address', $m['location']),
        ]);
    }

    /** Where contact-form messages are e-mailed: MAUZO_CONTACT_NOTIFY_EMAIL if set, else the support e-mail. */
    public static function notifyEmail(): ?string
    {
        return config('marketing.contact_notify_email') ?: self::details()['email'];
    }

    /** Digits-only international number for wa.me links (Tanzanian 07… numbers become 2557…). */
    public static function waNumber(?string $number): ?string
    {
        $d = preg_replace('/\D+/', '', (string) $number);
        if ($d === '') {
            return null;
        }

        return str_starts_with($d, '0') ? '255'.substr($d, 1) : $d;
    }
}
