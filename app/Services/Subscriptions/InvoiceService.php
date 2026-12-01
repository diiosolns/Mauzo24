<?php

namespace App\Services\Subscriptions;

use App\Models\Platform\PaymentTransaction;
use App\Models\Platform\SubscriptionInvoice;
use App\Models\User;
use App\Services\Platform\PlatformSettings;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class InvoiceService
{
    public function __construct(private PlatformSettings $settings) {}

    public function create(array $attributes, ?User $actor = null): SubscriptionInvoice
    {
        return DB::transaction(function () use ($attributes, $actor) {
            $invoice = SubscriptionInvoice::create(array_merge([
                'invoice_number' => 'TMP-'.bin2hex(random_bytes(8)),
                'currency' => 'TZS',
                'status' => SubscriptionInvoice::UNPAID,
                'issued_at' => now(),
                'due_at' => now()->addDays(max(0, $this->settings->int('subscriptions.invoice_due_days'))),
                'created_by' => $actor?->id,
            ], $attributes));

            $invoice->invoice_number = 'INV-'.now()->format('Ym').'-'.str_pad((string) $invoice->id, 6, '0', STR_PAD_LEFT);
            if ((float) $invoice->amount <= 0) {
                $invoice->status = SubscriptionInvoice::PAID;
                $invoice->paid_at = now();
            }
            $invoice->save();

            return $invoice;
        });
    }

    /**
     * Recompute amount_paid/status from collected (verified) payments, net of refunds.
     * Returns true when the invoice transitioned to PAID by this call.
     */
    public function recalculate(SubscriptionInvoice $invoice): bool
    {
        if ($invoice->status === SubscriptionInvoice::VOID) {
            return false;
        }

        $wasPaid = $invoice->status === SubscriptionInvoice::PAID;
        $payments = PaymentTransaction::where('invoice_id', $invoice->id)
            ->whereIn('status', PaymentTransaction::COLLECTED)->get();

        $paid = round($payments->sum(fn ($p) => $p->netAmount()), 2);
        $hadRefunds = $payments->sum(fn ($p) => (float) $p->refunded_amount) > 0;

        $invoice->amount_paid = $paid;
        if ((float) $invoice->amount <= 0 || $paid >= (float) $invoice->amount) {
            $invoice->status = SubscriptionInvoice::PAID;
            $invoice->paid_at ??= now();
        } elseif ($paid > 0) {
            $invoice->status = SubscriptionInvoice::PARTIAL;
            $invoice->paid_at = null;
        } else {
            $invoice->status = $hadRefunds ? SubscriptionInvoice::REFUNDED : SubscriptionInvoice::UNPAID;
            $invoice->paid_at = null;
        }
        $invoice->save();

        return ! $wasPaid && $invoice->status === SubscriptionInvoice::PAID;
    }

    public function void(SubscriptionInvoice $invoice, string $reason): void
    {
        if ((float) $invoice->amount_paid > 0) {
            throw new RuntimeException(__('An invoice with collected payments cannot be voided. Refund the payments first.'));
        }
        $invoice->update([
            'status' => SubscriptionInvoice::VOID,
            'notes' => trim(($invoice->notes ? $invoice->notes."\n" : '').'Voided: '.$reason),
        ]);
    }
}
