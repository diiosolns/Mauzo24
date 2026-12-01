<?php

namespace App\Support;

/**
 * Label lists that live in config files (payment methods, stock movement
 * types, statuses, permission names, report groups…) are written in English
 * and translated once per request, after the user's language is set, so
 * every screen that lists them shows them in that language.
 */
final class TranslatedConfig
{
    /** Config keys whose values are flat [key => label] lists. */
    private const LISTS = [
        'operations.payment_methods', 'operations.account_kinds', 'operations.stock_movement_types', 'operations.recurring_frequencies',
        'reports.exports.formats', 'reports.schedules.frequencies', 'reports.schedules.periods', 'preferences.themes',
        'platform.payment_methods', 'analytics.payment_methods', 'analytics.periods', 'analytics.transaction_types', 'analytics.payment_statuses',
    ];

    /** Config keys whose values are [key => ['label' => …]] lists. */
    private const LABELLED = ['documents.statuses', 'reports.groups', 'platform.features'];

    /** English originals per config repository, captured on first use (queue workers run many locales). */
    private static ?\WeakMap $originals = null;

    public static function apply(): void
    {
        $repo = app('config');
        self::$originals ??= new \WeakMap();
        if (! isset(self::$originals[$repo])) {
            $snap = [];
            foreach (array_merge(self::LISTS, self::LABELLED) as $key) {
                $snap[$key] = config($key);
            }
            self::$originals[$repo] = $snap;
        }
        // Always start from English so a previous request/job in another language cannot leak.
        foreach (self::$originals[$repo] as $key => $value) {
            config([$key => $value]);
        }
        if (app()->getLocale() === 'en') {
            return;
        }
        foreach (self::LISTS as $key) {
            $list = config($key);
            if (is_array($list)) {
                config([$key => array_map(fn ($v) => is_string($v) ? __($v) : $v, $list)]);
            }
        }
        foreach (self::LABELLED as $key) {
            $list = config($key);
            if (is_array($list)) {
                config([$key => array_map(fn ($v) => is_array($v) && isset($v['label']) ? ['label' => __($v['label'])] + $v : $v, $list)]);
            }
        }
    }
}
