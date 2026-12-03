<?php

namespace App\Services\Subscriptions;

use App\Models\Business;
use App\Models\Platform\BusinessSubscription as Sub;
use App\Models\Platform\SubscriptionEvent;
use App\Models\Platform\SubscriptionInvoice;
use App\Models\Platform\SubscriptionPlan;
use App\Models\Platform\SubscriptionPlanPrice;
use App\Models\User;
use App\Notifications\RenewalUpcoming;
use App\Notifications\SubscriptionActivated;
use App\Notifications\SubscriptionExpired;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\Notifier;
use App\Services\Platform\PlatformSettings;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Subscription lifecycle:
 *
 *   (none) ─trial─► TRIAL ─ends─► EXPIRED
 *   request/assign ─► PENDING ─approve / invoice paid─► ACTIVE ─ends─► GRACE ─grace ends─► EXPIRED
 *   ACTIVE ─renewal invoice paid─► ACTIVE (period extended; scheduled downgrade applied)
 *   any usable ─suspend─► SUSPENDED ─reactivate─► ACTIVE | GRACE | EXPIRED (by dates)
 *   any ─cancel─► CANCELLED
 *
 * Every transition writes a subscription_events row and an audit log entry.
 * A subscription never becomes ACTIVE because a payment was merely recorded:
 * only an admin approval or a VERIFIED payment that fully pays its invoice
 * activates it.
 */
class SubscriptionService
{
    public function __construct(
        private PlatformSettings $settings,
        private InvoiceService $invoices,
        private Notifier $notifier,
        private AuditLogger $audit,
    ) {}

    // ───────────────────────────── queries ─────────────────────────────

    /** The business's governing subscription (excludes pending requests and cancelled rows). */
    public function current(string $businessid): ?Sub
    {
        return Sub::where('businessid', $businessid)
            ->whereNotIn('status', [Sub::PENDING, Sub::CANCELLED])
            ->with('plan.features', 'price', 'scheduledPrice')
            ->latest('id')->first();
    }

    public function pending(string $businessid): ?Sub
    {
        return Sub::where('businessid', $businessid)->where('status', Sub::PENDING)
            ->with('plan', 'price')->latest('id')->first();
    }

    public static function monthlyRate(?SubscriptionPlanPrice $price): float
    {
        return $price && $price->months > 0 ? (float) $price->price / $price->months : 0.0;
    }

    // ───────────────────────────── creation ─────────────────────────────

    public function startTrial(string $businessid, ?User $actor = null, ?SubscriptionPlan $plan = null): Sub
    {
        $plan ??= SubscriptionPlan::where('code', $this->settings->get('subscriptions.trial_plan'))->first()
            ?? SubscriptionPlan::where('is_active', true)->where('is_public', true)->orderBy('sort_order')->firstOrFail();
        $days = max(1, $this->settings->int('subscriptions.trial_days') ?: (int) $plan->trial_days ?: 14);

        $sub = Sub::create([
            'businessid' => $businessid,
            'plan_id' => $plan->id,
            'status' => Sub::TRIAL,
            'amount' => 0,
            'starts_at' => now(),
            'ends_at' => now()->addDays($days),
            'trial_ends_at' => now()->addDays($days),
            'auto_renew' => false,
        ]);

        $this->event($sub, 'trial_started', null, Sub::TRIAL, $actor, null, $plan->id, "{$days}-day free trial");

        return $sub;
    }

    /**
     * Grandfathered subscription for businesses that existed before Phase 2:
     * every feature, no expiry. Used by `php artisan mauzo:platform-setup`.
     */
    public function grandfather(string $businessid): ?Sub
    {
        if (Sub::where('businessid', $businessid)->exists()) {
            return null;
        }
        $plan = SubscriptionPlan::where('code', 'legacy')->firstOrFail();
        $sub = Sub::create([
            'businessid' => $businessid, 'plan_id' => $plan->id, 'status' => Sub::ACTIVE, 'amount' => 0,
            'starts_at' => now(), 'ends_at' => null, 'auto_renew' => false,
            'notes' => 'Grandfathered: business existed before subscription billing.',
        ]);
        $this->event($sub, 'grandfathered', null, Sub::ACTIVE, null, null, $plan->id);

        return $sub;
    }

    /**
     * Request (owner) or assign (admin) a plan/cycle for a business.
     *
     * - same plan & cycle as an active paid subscription → renewal invoice
     * - cheaper monthly rate than the active paid plan   → downgrade scheduled for the period end
     * - otherwise (new, trial → paid, upgrade, expired)  → PENDING subscription + invoice,
     *   upgrades credited with the unused value of the current paid period.
     *
     * @return array{subscription: Sub, invoice: ?SubscriptionInvoice, outcome: string}
     */
    public function requestPlan(string $businessid, SubscriptionPlanPrice $price, ?User $actor, bool $approveNow = false, ?string $notes = null): array
    {
        $price->loadMissing('plan');
        if (! $price->is_active || ! $price->plan->is_active) {
            throw new RuntimeException(__('This plan or billing cycle is not available.'));
        }

        return DB::transaction(function () use ($businessid, $price, $actor, $approveNow, $notes) {
            $current = $this->current($businessid);
            $paidCurrent = $current && in_array($current->status, [Sub::ACTIVE, Sub::GRACE], true) && (float) $current->amount > 0;

            if ($paidCurrent && $current->plan_price_id === $price->id) {
                $invoice = $this->issueRenewalInvoice($current, $actor);

                return ['subscription' => $current, 'invoice' => $invoice, 'outcome' => 'renewal'];
            }

            if ($paidCurrent && $current->status === Sub::ACTIVE
                && self::monthlyRate($price) < self::monthlyRate($current->price)) {
                $current->update(['scheduled_plan_price_id' => $price->id]);
                $this->voidOpenRenewalInvoices($current);
                $this->event($current, 'downgrade_scheduled', $current->status, $current->status, $actor,
                    $current->plan_id, $price->plan_id, "Takes effect at renewal on {$current->ends_at?->format('Y-m-d')}");

                return ['subscription' => $current, 'invoice' => null, 'outcome' => 'downgrade_scheduled'];
            }

            // Replace any earlier pending request.
            Sub::where('businessid', $businessid)->where('status', Sub::PENDING)->get()
                ->each(fn (Sub $old) => $this->cancel($old, $actor, 'Superseded by a new plan request'));

            $credit = $paidCurrent ? $this->unusedCredit($current) : 0.0;
            $amount = round(max(0, (float) $price->price - $credit), 2);

            $sub = Sub::create([
                'businessid' => $businessid,
                'plan_id' => $price->plan_id,
                'plan_price_id' => $price->id,
                'billing_cycle' => $price->billing_cycle,
                'status' => Sub::PENDING,
                'amount' => $price->price,
                'auto_renew' => true,
                'previous_subscription_id' => $current?->id,
                'notes' => $notes,
            ]);

            $kind = ! $current ? 'new' : ($paidCurrent && self::monthlyRate($price) > self::monthlyRate($current->price) ? 'upgrade' : 'new');
            $invoice = $this->invoices->create([
                'businessid' => $businessid,
                'business_subscription_id' => $sub->id,
                'plan_id' => $price->plan_id,
                'billing_cycle' => $price->billing_cycle,
                'kind' => $kind,
                'subtotal' => $price->price,
                'credit' => round(min($credit, (float) $price->price), 2),
                'amount' => $amount,
                'notes' => $credit > 0 ? 'Credit for unused days of the current plan.' : null,
            ], $actor);

            $this->event($sub, 'requested', null, Sub::PENDING, $actor, $current?->plan_id, $price->plan_id,
                $notes, ['invoice' => $invoice->invoice_number, 'credit' => $credit]);

            if ($approveNow || $invoice->status === SubscriptionInvoice::PAID) {
                $this->approve($sub, $actor, $approveNow ? 'approved' : 'activated');
            }

            return ['subscription' => $sub->fresh(['plan', 'price']), 'invoice' => $invoice, 'outcome' => $kind];
        });
    }

    // ───────────────────────────── transitions ─────────────────────────────

    /** Activate a PENDING subscription (manual approval or fully paid invoice). */
    public function approve(Sub $sub, ?User $actor, string $event = 'approved'): Sub
    {
        if ($sub->status !== Sub::PENDING) {
            throw new RuntimeException(__('Only pending subscriptions can be approved.'));
        }

        return DB::transaction(function () use ($sub, $actor, $event) {
            $sub->loadMissing('price', 'plan');
            $previous = $this->current($sub->businessid);
            $months = $sub->price?->months;

            $sub->update([
                'status' => Sub::ACTIVE,
                'starts_at' => now(),
                'ends_at' => $months ? now()->addMonthsNoOverflow($months) : null,
                'trial_ends_at' => null,
                'grace_ends_at' => null,
                'approved_by' => $actor?->id,
                'approved_at' => now(),
                'previous_subscription_id' => $previous?->id ?? $sub->previous_subscription_id,
            ]);

            if ($previous && $previous->id !== $sub->id) {
                $from = $previous->status;
                $previous->update(['status' => Sub::CANCELLED, 'cancelled_at' => now(), 'auto_renew' => false]);
                $this->voidOpenRenewalInvoices($previous);
                $this->event($previous, 'replaced', $from, Sub::CANCELLED, $actor, $previous->plan_id, $sub->plan_id);
            }

            $label = $event;
            if ($previous && $previous->price && $sub->price) {
                $label = self::monthlyRate($sub->price) > self::monthlyRate($previous->price) ? 'upgraded'
                    : (self::monthlyRate($sub->price) < self::monthlyRate($previous->price) ? 'downgraded' : $event);
            }
            $this->event($sub, $label, Sub::PENDING, Sub::ACTIVE, $actor, $previous?->plan_id, $sub->plan_id);
            $this->notifier->toBusinessOwner($sub->businessid, new SubscriptionActivated($sub->fresh('plan')));

            return $sub;
        });
    }

    /** Called when an invoice becomes fully paid by verified payments. */
    public function invoicePaid(SubscriptionInvoice $invoice, ?User $actor): void
    {
        $sub = $invoice->subscription;
        if (! $sub) {
            return;
        }

        if ($sub->status === Sub::PENDING && in_array($invoice->kind, ['new', 'upgrade'], true)) {
            $this->approve($sub, $actor, 'activated');
        } elseif ($invoice->kind === 'renewal') {
            $this->renew($sub, $invoice, $actor);
        }
    }

    public function renew(Sub $sub, SubscriptionInvoice $invoice, ?User $actor): Sub
    {
        return DB::transaction(function () use ($sub, $invoice, $actor) {
            $sub->loadMissing('price', 'scheduledPrice');
            $from = $sub->status;
            $fromPlan = $sub->plan_id;

            if ($sub->scheduledPrice) {
                $new = $sub->scheduledPrice;
                $sub->fill([
                    'plan_id' => $new->plan_id, 'plan_price_id' => $new->id, 'billing_cycle' => $new->billing_cycle,
                    'amount' => $new->price, 'scheduled_plan_price_id' => null,
                ]);
                $sub->setRelation('price', $new);
            }

            $months = $sub->price?->months ?? 1;
            $base = $invoice->period_start && $sub->ends_at && $sub->ends_at->isFuture() ? $sub->ends_at : now();
            $sub->fill([
                'status' => Sub::ACTIVE,
                'ends_at' => $base->copy()->addMonthsNoOverflow($months),
                'grace_ends_at' => null,
                'suspended_at' => null,
            ])->save();

            if ($fromPlan !== $sub->plan_id) {
                $this->event($sub, 'downgraded', $from, Sub::ACTIVE, $actor, $fromPlan, $sub->plan_id);
            }
            $this->event($sub, $from === Sub::EXPIRED ? 'reactivated' : 'renewed', $from, Sub::ACTIVE, $actor,
                $fromPlan, $sub->plan_id, null, ['invoice' => $invoice->invoice_number, 'ends_at' => $sub->ends_at?->toDateString()]);
            $this->notifier->toBusinessOwner($sub->businessid, new SubscriptionActivated($sub->fresh('plan'), true));

            return $sub;
        });
    }

    public function suspend(Sub $sub, ?User $actor, string $reason): void
    {
        if (! in_array($sub->status, [Sub::TRIAL, Sub::ACTIVE, Sub::GRACE, Sub::EXPIRED], true)) {
            throw new RuntimeException(__('This subscription cannot be suspended.'));
        }
        $from = $sub->status;
        $sub->update(['status' => Sub::SUSPENDED, 'suspended_at' => now()]);
        $this->event($sub, 'suspended', $from, Sub::SUSPENDED, $actor, notes: $reason);
    }

    public function reactivate(Sub $sub, ?User $actor): void
    {
        if ($sub->status !== Sub::SUSPENDED) {
            throw new RuntimeException(__('Only suspended subscriptions can be reactivated.'));
        }
        $to = match (true) {
            $sub->trial_ends_at !== null && $sub->trial_ends_at->isFuture() => Sub::TRIAL,
            $sub->ends_at === null || $sub->ends_at->isFuture() => Sub::ACTIVE,
            $sub->grace_ends_at !== null && $sub->grace_ends_at->isFuture() => Sub::GRACE,
            default => Sub::EXPIRED,
        };
        $sub->update(['status' => $to, 'suspended_at' => null]);
        $this->event($sub, 'reactivated', Sub::SUSPENDED, $to, $actor);
    }

    public function cancel(Sub $sub, ?User $actor, string $reason): void
    {
        if ($sub->status === Sub::CANCELLED) {
            return;
        }
        $from = $sub->status;
        $sub->update(['status' => Sub::CANCELLED, 'cancelled_at' => now(), 'auto_renew' => false]);
        $sub->invoices()->whereIn('status', SubscriptionInvoice::OUTSTANDING)->where('amount_paid', 0)
            ->get()->each(fn ($inv) => $this->invoices->void($inv, 'Subscription cancelled'));
        $this->event($sub, 'cancelled', $from, Sub::CANCELLED, $actor, notes: $reason);
    }

    public function extend(Sub $sub, int $days, ?User $actor, string $reason): void
    {
        $from = $sub->status;
        $base = $sub->ends_at && $sub->ends_at->isFuture() ? $sub->ends_at : now();
        $sub->update([
            'ends_at' => $base->copy()->addDays($days),
            'trial_ends_at' => $sub->status === Sub::TRIAL ? $base->copy()->addDays($days) : $sub->trial_ends_at,
            'status' => in_array($sub->status, [Sub::GRACE, Sub::EXPIRED], true) ? Sub::ACTIVE : $sub->status,
            'grace_ends_at' => null,
        ]);
        $this->event($sub, 'extended', $from, $sub->status, $actor, notes: "+{$days} days: {$reason}");
    }

    public function issueRenewalInvoice(Sub $sub, ?User $actor = null): ?SubscriptionInvoice
    {
        $existing = $sub->invoices()->where('kind', 'renewal')->whereIn('status', SubscriptionInvoice::OUTSTANDING)->first();
        if ($existing) {
            return $existing;
        }

        $sub->loadMissing('price', 'scheduledPrice');
        $price = $sub->scheduledPrice ?? $sub->price;
        if (! $price || (float) $price->price <= 0) {
            return null;
        }

        $start = $sub->ends_at && $sub->ends_at->isFuture() ? $sub->ends_at->copy() : now();
        $invoice = $this->invoices->create([
            'businessid' => $sub->businessid,
            'business_subscription_id' => $sub->id,
            'plan_id' => $price->plan_id,
            'billing_cycle' => $price->billing_cycle,
            'kind' => 'renewal',
            'period_start' => $start,
            'period_end' => $start->copy()->addMonthsNoOverflow($price->months),
            'subtotal' => $price->price,
            'amount' => $price->price,
            'due_at' => $start,
        ], $actor);
        $this->event($sub, 'renewal_invoiced', $sub->status, $sub->status, $actor, meta: ['invoice' => $invoice->invoice_number]);

        return $invoice;
    }

    /**
     * Daily lifecycle run (scheduler / cron). Idempotent.
     *
     * @return array<string, int>
     */
    public function processLifecycle(?CarbonInterface $now = null): array
    {
        $now ??= now();
        $stats = ['trials_expired' => 0, 'grace_started' => 0, 'expired' => 0, 'renewal_invoices' => 0, 'reminders' => 0];

        // Ended trials → expired; ended paid periods → grace (or expired); ended grace → expired.
        Sub::where(fn ($q) => $q
            ->where(fn ($q) => $q->whereIn('status', [Sub::TRIAL, Sub::ACTIVE])->whereNotNull('ends_at')->where('ends_at', '<=', $now))
            ->orWhere(fn ($q) => $q->where('status', Sub::GRACE)->whereNotNull('grace_ends_at')->where('grace_ends_at', '<=', $now)))
            ->get()
            ->each(function (Sub $sub) use (&$stats, $now) {
                foreach ($this->applyExpiry($sub, $now) as $event) {
                    $stats[match ($event) {
                        'trial_expired' => 'trials_expired', 'grace_started' => 'grace_started', default => 'expired'
                    }]++;
                }
            });

        // Renewal invoices & reminders ahead of the period end.
        $invoiceDays = max(0, $this->settings->int('subscriptions.invoice_days_before'));
        $reminderDays = max(0, $this->settings->int('notifications.renewal_reminder_days'));
        $horizon = $now->copy()->addDays(max($invoiceDays, $reminderDays));

        Sub::whereIn('status', [Sub::ACTIVE, Sub::GRACE])->where('auto_renew', true)
            ->whereNotNull('ends_at')->where('ends_at', '<=', $horizon)->where('amount', '>', 0)->get()
            ->each(function (Sub $sub) use (&$stats, $now, $invoiceDays, $reminderDays) {
                $invoice = null;
                if ($sub->ends_at->lte($now->copy()->addDays($invoiceDays)) || $sub->status === Sub::GRACE) {
                    $before = $sub->invoices()->where('kind', 'renewal')->count();
                    $invoice = $this->issueRenewalInvoice($sub);
                    $stats['renewal_invoices'] += $sub->invoices()->where('kind', 'renewal')->count() - $before;
                }
                $periodKey = $sub->ends_at->toDateString();
                $alreadyReminded = SubscriptionEvent::where('business_subscription_id', $sub->id)
                    ->where('event', 'renewal_reminder_sent')->where('notes', $periodKey)->exists();
                if (! $alreadyReminded && $sub->ends_at->lte($now->copy()->addDays($reminderDays))) {
                    $this->notifier->toBusinessOwner($sub->businessid, new RenewalUpcoming($sub->fresh('plan'), $invoice));
                    $this->event($sub, 'renewal_reminder_sent', $sub->status, $sub->status, null, notes: $periodKey);
                    $stats['reminders']++;
                }
            });

        return $stats;
    }

    /**
     * Bring one subscription's status in line with its dates. The daily scheduler does this for
     * every business; the request pipeline calls it too, so an expired subscription is never
     * treated as active just because the cron job did not run.
     */
    public function refreshStatus(Sub $sub, ?CarbonInterface $now = null): Sub
    {
        $now ??= now();
        $due = match ($sub->status) {
            Sub::TRIAL, Sub::ACTIVE => $sub->ends_at !== null && $sub->ends_at->lte($now),
            Sub::GRACE => $sub->grace_ends_at !== null && $sub->grace_ends_at->lte($now),
            default => false,
        };
        if ($due) {
            DB::transaction(function () use ($sub, $now) {
                $locked = Sub::whereKey($sub->id)->lockForUpdate()->first();
                if ($locked && $locked->status === $sub->status) {   // not already moved by a parallel request
                    $this->applyExpiry($sub, $now);
                } elseif ($locked) {
                    $sub->setRawAttributes($locked->getAttributes(), true);
                }
            });
        }

        return $sub;
    }

    /**
     * Move a subscription whose period has ended to its next state. Returns the events written
     * (a long-overdue paid subscription can pass through grace straight to expired).
     *
     * @return list<string>
     */
    private function applyExpiry(Sub $sub, CarbonInterface $now): array
    {
        $events = [];
        $graceDays = max(0, $this->settings->int('subscriptions.grace_days'));

        if ($sub->status === Sub::TRIAL && $sub->ends_at && $sub->ends_at->lte($now)) {
            $sub->update(['status' => Sub::EXPIRED]);                     // no grace for free trials
            $this->event($sub, $events[] = 'trial_expired', Sub::TRIAL, Sub::EXPIRED, null);
            $this->notifier->toBusinessOwner($sub->businessid, new SubscriptionExpired($sub->fresh('plan')));

            return $events;
        }
        if ($sub->status === Sub::ACTIVE && $sub->ends_at && $sub->ends_at->lte($now)) {
            if ($graceDays > 0) {
                $sub->update(['status' => Sub::GRACE, 'grace_ends_at' => $sub->ends_at->copy()->addDays($graceDays)]);
                $this->event($sub, $events[] = 'grace_started', Sub::ACTIVE, Sub::GRACE, null);
                if ($sub->grace_ends_at->gt($now)) {
                    $this->notifier->toBusinessOwner($sub->businessid, new SubscriptionExpired($sub->fresh('plan'), true));
                }
            } else {
                $sub->update(['status' => Sub::EXPIRED]);
                $this->event($sub, $events[] = 'expired', Sub::ACTIVE, Sub::EXPIRED, null);
                $this->notifier->toBusinessOwner($sub->businessid, new SubscriptionExpired($sub->fresh('plan')));

                return $events;
            }
        }
        if ($sub->status === Sub::GRACE && $sub->grace_ends_at && $sub->grace_ends_at->lte($now)) {
            $sub->update(['status' => Sub::EXPIRED]);
            $this->event($sub, $events[] = 'expired', Sub::GRACE, Sub::EXPIRED, null);
            $this->notifier->toBusinessOwner($sub->businessid, new SubscriptionExpired($sub->fresh('plan')));
        }

        return $events;
    }

    // ───────────────────────────── helpers ─────────────────────────────

    /** Unused value of the current paid period (pro-rata by time). */
    public function unusedCredit(Sub $current): float
    {
        if (! $current->starts_at || ! $current->ends_at || $current->ends_at->isPast() || (float) $current->amount <= 0) {
            return 0.0;
        }
        $paid = $current->invoices()->where('status', SubscriptionInvoice::PAID)->where('amount', '>', 0)->exists();
        if (! $paid) {
            return 0.0;
        }
        $total = max(1, $current->starts_at->diffInSeconds($current->ends_at));
        $remaining = max(0, now()->diffInSeconds($current->ends_at, false));

        return round((float) $current->amount * min(1, $remaining / $total), 2);
    }

    private function voidOpenRenewalInvoices(Sub $sub): void
    {
        $sub->invoices()->where('kind', 'renewal')->whereIn('status', SubscriptionInvoice::OUTSTANDING)
            ->where('amount_paid', 0)->get()
            ->each(fn ($inv) => $this->invoices->void($inv, 'Plan changed'));
    }

    public function event(Sub $sub, string $event, ?string $from, ?string $to, ?User $actor,
        ?int $fromPlan = null, ?int $toPlan = null, ?string $notes = null, array $meta = []): void
    {
        SubscriptionEvent::create([
            'businessid' => $sub->businessid,
            'business_subscription_id' => $sub->id,
            'event' => $event,
            'from_status' => $from,
            'to_status' => $to,
            'from_plan_id' => $fromPlan,
            'to_plan_id' => $toPlan ?? $sub->plan_id,
            'performed_by' => $actor?->id,
            'notes' => $notes,
            'meta' => $meta ?: null,
        ]);
        $this->audit->log('subscription.'.$event, $sub, ['status' => $from], ['status' => $to] + $meta,
            ['notes' => $notes], businessid: $sub->businessid, userId: $actor?->id);
    }

    /** Owner of the business (for notifications). */
    public function ownerOf(string $businessid): ?User
    {
        return Business::where('businessid', $businessid)->first()?->owner;
    }
}
