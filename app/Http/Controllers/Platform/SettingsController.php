<?php

namespace App\Http\Controllers\Platform;

use App\Http\Controllers\Controller;
use App\Models\Platform\SubscriptionPlan;
use App\Services\Audit\AuditLogger;
use App\Services\Platform\PlatformSettings;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SettingsController extends Controller
{
    public const GROUPS = [
        'Branding' => ['branding.platform_name', 'branding.tagline', 'branding.primary_color'],
        'Support contacts' => ['support.email', 'support.phone', 'support.whatsapp', 'support.address', 'support.payment_instructions'],
        'Notifications' => ['notifications.mail_enabled', 'notifications.admin_email', 'notifications.renewal_reminder_days'],
        'Subscription rules' => ['subscriptions.trial_days', 'subscriptions.trial_plan', 'subscriptions.grace_days', 'subscriptions.invoice_days_before', 'subscriptions.invoice_due_days', 'subscriptions.enforcement'],
        'Feature flags' => ['flags.registration_open', 'flags.trial_on_registration', 'flags.owner_billing_portal', 'flags.owner_payment_submission', 'flags.announcements'],
    ];

    public const LABELS = [
        'branding.platform_name' => 'Platform name',
        'branding.tagline' => 'Tagline',
        'branding.primary_color' => 'Primary colour (hex)',
        'support.email' => 'Support e-mail',
        'support.phone' => 'Support phone',
        'support.whatsapp' => 'WhatsApp number',
        'support.address' => 'Postal / physical address',
        'support.payment_instructions' => 'Payment instructions shown on invoices',
        'notifications.mail_enabled' => 'Send e-mail notifications',
        'notifications.admin_email' => 'Copy platform alerts to this e-mail',
        'notifications.renewal_reminder_days' => 'Renewal reminder (days before expiry)',
        'subscriptions.trial_days' => 'Free trial length (days)',
        'subscriptions.trial_plan' => 'Plan used for free trials',
        'subscriptions.grace_days' => 'Grace period after expiry (days)',
        'subscriptions.invoice_days_before' => 'Issue renewal invoices (days before expiry)',
        'subscriptions.invoice_due_days' => 'Invoice payment terms (days)',
        'subscriptions.enforcement' => 'Expired / suspended subscription enforcement',
        'flags.registration_open' => 'Allow new self-registrations',
        'flags.trial_on_registration' => 'Start a free trial for new businesses',
        'flags.owner_billing_portal' => 'Business owners can see the Billing page',
        'flags.owner_payment_submission' => 'Owners can submit payment references',
        'flags.announcements' => 'Enable platform announcements',
    ];

    public function edit(PlatformSettings $settings)
    {
        return view('platform.settings.edit', [
            'values' => $settings->all(),
            'groups' => self::GROUPS,
            'labels' => self::LABELS,
            'plans' => SubscriptionPlan::where('is_active', true)->orderBy('sort_order')->get(),
        ]);
    }

    public function update(Request $request, PlatformSettings $settings, AuditLogger $audit)
    {
        $data = $request->validate([
            'branding_platform_name' => 'required|string|max:60',
            'branding_tagline' => 'nullable|string|max:150',
            'branding_primary_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'support_email' => 'nullable|email|max:150',
            'support_phone' => 'nullable|string|max:30',
            'support_whatsapp' => 'nullable|string|max:30',
            'support_address' => 'nullable|string|max:255',
            'support_payment_instructions' => 'nullable|string|max:1000',
            'notifications_admin_email' => 'nullable|email|max:150',
            'notifications_renewal_reminder_days' => 'required|integer|min:0|max:60',
            'subscriptions_trial_days' => 'required|integer|min:1|max:365',
            'subscriptions_trial_plan' => ['required', Rule::exists('subscription_plans', 'code')],
            'subscriptions_grace_days' => 'required|integer|min:0|max:90',
            'subscriptions_invoice_days_before' => 'required|integer|min:0|max:60',
            'subscriptions_invoice_due_days' => 'required|integer|min:0|max:90',
            'subscriptions_enforcement' => 'required|in:off,warn,enforce',
        ]);

        $old = $settings->all();
        foreach (array_merge(...array_values(self::GROUPS)) as $key) {
            $field = str_replace('.', '_', $key);
            $value = in_array($key, config('platform.boolean_settings'), true)
                ? $request->boolean($field)
                : ($data[$field] ?? '');
            $settings->set($key, $value, $request->user()->id);
        }
        $new = $settings->all();
        $changed = array_keys(array_filter($new, fn ($v, $k) => ($old[$k] ?? null) !== $v, ARRAY_FILTER_USE_BOTH));
        $audit->log('platform.settings_updated', 'platform_settings',
            array_intersect_key($old, array_flip($changed)), array_intersect_key($new, array_flip($changed)), businessid: '');

        return back()->with('success', __(':v1 setting(s) updated.', ['v1' => count($changed)]));
    }
}
