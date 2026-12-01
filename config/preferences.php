<?php

/*
|--------------------------------------------------------------------------
| User interface preferences (Phase 8)
|--------------------------------------------------------------------------
| Defaults for every user; each user can change them under Preferences.
| Times are stored in the application time zone (APP_TIMEZONE) and shown in
| the user's time zone.
*/

return [
    'locales' => ['sw' => 'Kiswahili', 'en' => 'English'],
    'default_locale' => env('APP_LOCALE', 'sw'),

    'themes' => ['auto' => 'System (follow device)', 'light' => 'Light', 'dark' => 'Dark'],
    'default_theme' => 'auto',

    'default_timezone' => env('MAUZO_USER_TIMEZONE', 'Africa/Dar_es_Salaam'),
    // Offered first in the time zone list (East Africa); every IANA zone is accepted.
    'common_timezones' => ['Africa/Dar_es_Salaam', 'Africa/Nairobi', 'Africa/Kampala', 'Africa/Kigali', 'Africa/Lusaka', 'Africa/Johannesburg', 'UTC', 'Europe/London', 'Asia/Dubai'],

    // key => [PHP date format, PHP date-time format, example label]
    'date_formats' => [
        'dmy' => ['d/m/Y', 'd/m/Y H:i', '31/12/2026'],
        'd_mon_y' => ['d M Y', 'd M Y H:i', '31 Dec 2026'],
        'ymd' => ['Y-m-d', 'Y-m-d H:i', '2026-12-31'],
        'mdy' => ['m/d/Y', 'm/d/Y h:i A', '12/31/2026'],
    ],
    'default_date_format' => 'd_mon_y',

    // key => [decimal point, thousands separator, example]
    'number_formats' => [
        'comma_dot' => ['.', ',', '1,234,567.89'],
        'space_dot' => ['.', ' ', '1 234 567.89'],
        'dot_comma' => [',', '.', '1.234.567,89'],
    ],
    'default_number_format' => 'comma_dot',
];
