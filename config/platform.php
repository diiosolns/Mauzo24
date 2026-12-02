<?php

/*
|--------------------------------------------------------------------------
| Mauzo24 platform administration (Phase 2)
|--------------------------------------------------------------------------
*/

return [

    /*
    | Platform roles → abilities. `super_admin` is the platform owner role:
    | only an existing super_admin may grant or revoke it, and the last
    | super_admin can never be removed. Legacy users.role = 'admin' is treated
    | as super_admin for backwards compatibility.
    */
    'roles' => [
        'super_admin' => ['label' => 'Platform owner (super admin)', 'abilities' => ['*']],
        'admin' => ['label' => 'Platform administrator', 'abilities' => [
            'platform.view', 'businesses.view', 'businesses.manage', 'businesses.usage', 'catalog.manage',
            'users.view', 'users.manage', 'users.reset_access', 'roles.manage',
            'subscriptions.view', 'subscriptions.manage', 'plans.manage',
            'payments.view', 'payments.record', 'payments.verify', 'payments.refund',
            'reports.view', 'announcements.send', 'audit.view', 'messages.manage', 'payment_details.manage',
        ]],
        'finance' => ['label' => 'Finance officer', 'abilities' => [
            'platform.view', 'businesses.view', 'subscriptions.view', 'subscriptions.manage',
            'payments.view', 'payments.record', 'payments.verify', 'payments.refund', 'reports.view', 'payment_details.manage',
        ]],
        'support' => ['label' => 'Support agent', 'abilities' => [
            'platform.view', 'businesses.view', 'businesses.usage', 'users.view', 'users.reset_access',
            'subscriptions.view', 'payments.view', 'audit.view', 'messages.manage',
        ]],
    ],

    'legacy_admin_roles' => ['admin', 'Admin'],

    /*
    | Feature catalog used by plans. `module.*` keys gate whole route groups,
    | `limit.*` keys carry a numeric limit (null = unlimited).
    */
    'features' => [
        'module.sales' => ['label' => 'Sales & customers', 'type' => 'module'],
        'module.purchases' => ['label' => 'Purchases & stock', 'type' => 'module'],
        'module.expenses' => ['label' => 'Expenses', 'type' => 'module'],
        'module.banking' => ['label' => 'Banking', 'type' => 'module'],
        'module.wakala' => ['label' => 'Wakala (mobile money agency)', 'type' => 'module'],
        'module.assets' => ['label' => 'Assets register', 'type' => 'module'],
        'module.analytics' => ['label' => 'Analytics dashboards', 'type' => 'module'],
        'limit.users' => ['label' => 'Users per business', 'type' => 'limit'],
        'limit.products' => ['label' => 'Products per business', 'type' => 'limit'],
        'limit.businesses' => ['label' => 'Businesses per owner', 'type' => 'limit'],
    ],

    'billing_cycles' => [
        'monthly' => ['label' => 'Monthly', 'months' => 1],
        'quarterly' => ['label' => 'Quarterly', 'months' => 3],
        'annual' => ['label' => 'Annual', 'months' => 12],
    ],

    'payment_methods' => [
        'cash' => 'Cash',
        'bank_transfer' => 'Bank transfer',
        'mobile_money' => 'Mobile money',
        'gateway' => 'Online gateway',
    ],

    'payment_providers' => [
        'mpesa' => 'M-Pesa (Vodacom)',
        'airtel_money' => 'Airtel Money',
        'mixx_by_yas' => 'Mixx by Yas (Tigo Pesa)',
        'halopesa' => 'HaloPesa',
        'crdb' => 'CRDB Bank',
        'nmb' => 'NMB Bank',
        'nbc' => 'NBC Bank',
        'other' => 'Other',
    ],

    /*
    | Payment gateway drivers (provider-agnostic). Only drivers listed here can
    | be resolved. 'manual' records an intent and never confirms by itself.
    */
    'gateways' => [
        'manual' => \App\Services\Payments\Gateways\ManualGateway::class,
    ],

    /*
    | Notification catalog (keys used by preferences). `audience` is informational.
    */
    'notifications' => [
        'business_registered' => ['label' => 'New business registration', 'audience' => 'platform'],
        'contact_message' => ['label' => 'Message from the website contact form', 'audience' => 'platform'],
        'subscription_activated' => ['label' => 'Subscription activated / renewed', 'audience' => 'owner'],
        'subscription_expired' => ['label' => 'Subscription expired', 'audience' => 'owner'],
        'renewal_upcoming' => ['label' => 'Upcoming renewal', 'audience' => 'owner'],
        'payment_received' => ['label' => 'Payment received', 'audience' => 'owner'],
        'payment_failed' => ['label' => 'Payment failed or rejected', 'audience' => 'owner'],
        'payment_submitted' => ['label' => 'Payment awaiting verification', 'audience' => 'platform'],
        'suspicious_activity' => ['label' => 'Suspicious account activity', 'audience' => 'all'],
        'business_suspended' => ['label' => 'Business suspended / reactivated', 'audience' => 'owner'],
        'announcement' => ['label' => 'Platform announcements', 'audience' => 'all'],
    ],

    /*
    | Defaults for platform_settings (editable in Platform → Settings).
    */
    'settings' => [
        // Branding
        'branding.platform_name' => 'Mauzo24',
        'branding.tagline' => 'Business management for growing businesses',
        'branding.primary_color' => '#5f38f9',
        // Support contacts
        'support.email' => '',
        'support.phone' => '',
        'support.whatsapp' => '',
        'support.address' => '',
        'support.payment_instructions' => 'Pay via mobile money or bank transfer and submit the transaction reference from the Billing page.',
        // Notifications
        'notifications.mail_enabled' => true,
        'notifications.admin_email' => '',
        'notifications.renewal_reminder_days' => 7,
        // Subscription rules
        'subscriptions.trial_days' => 14,
        'subscriptions.trial_plan' => 'standard',
        'subscriptions.grace_days' => 7,
        'subscriptions.invoice_days_before' => 7,
        'subscriptions.enforcement' => 'warn', // off, warn, enforce
        'subscriptions.invoice_due_days' => 7,
        // Feature flags
        'flags.registration_open' => true,
        'flags.trial_on_registration' => true,
        'flags.owner_billing_portal' => true,
        'flags.owner_payment_submission' => true,
        'flags.announcements' => true,
    ],

    // Platform settings that hold booleans / integers (for casting & validation)
    'boolean_settings' => [
        'notifications.mail_enabled', 'flags.registration_open', 'flags.trial_on_registration',
        'flags.owner_billing_portal', 'flags.owner_payment_submission', 'flags.announcements',
    ],
    'integer_settings' => [
        'notifications.renewal_reminder_days', 'subscriptions.trial_days', 'subscriptions.grace_days',
        'subscriptions.invoice_days_before', 'subscriptions.invoice_due_days',
    ],
];
