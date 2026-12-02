<?php

/*
|--------------------------------------------------------------------------
| Public marketing site (/, /pricing, /aboutus, /contactus, /support, /blog)
|--------------------------------------------------------------------------
| Fallback contact details. The site uses Platform → Settings → Support contacts (and the
| platform name) first; these values are shown only for fields left blank there.
| Prices are NOT configured here: /pricing reads the public plans in the database
| (Platform → Plans & pricing), so the site always matches what the system bills.
*/
return [
    'company' => env('MAUZO_COMPANY_NAME', 'Mauzo24'),
    'phone' => env('MAUZO_CONTACT_PHONE', '+255 752 194092'),
    'whatsapp' => env('MAUZO_CONTACT_WHATSAPP', '255752194092'),   // international format, digits only (wa.me)
    'email' => env('MAUZO_CONTACT_EMAIL', 'diiosolns@gmail.com'),
    'location' => env('MAUZO_CONTACT_LOCATION', 'Dar es Salaam, Tanzania'),
    'hours' => env('MAUZO_CONTACT_HOURS', 'Mon–Sat, 08:00–18:00 EAT'),

    // Contact form: where new messages are e-mailed (in addition to the platform inbox).
    // Left empty, the support e-mail from Platform → Settings (or 'email' above) is used.
    'contact_notify_email' => env('MAUZO_CONTACT_NOTIFY_EMAIL'),
    'contact_subjects' => ['sales' => 'Pricing and plans', 'demo' => 'Request a demo', 'support' => 'Help with my account', 'partnership' => 'Partnership', 'other' => 'Something else'],
];
