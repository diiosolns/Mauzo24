<?php

namespace App\Services\Payments;

use App\Models\Platform\PaymentRefund;
use App\Models\Platform\PaymentTransaction as Payment;
use App\Models\Platform\SubscriptionInvoice;
use App\Models\User;
use App\Notifications\PaymentFailed;
use App\Notifications\PaymentReceived;
use App\Notifications\PaymentSubmitted;
use App\Services\Audit\AuditLogger;
use App\Services\Notifications\Notifier;
use App\Services\Subscriptions\InvoiceService;
use App\Services\Subscriptions\SubscriptionService;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Platform (subscription) payments.
 *
 *   record()  → PENDING   (never counted as revenue, never activates anything)
 *   verify()  → VERIFIED  (receipt issued, invoice recalculated, subscription activated/renewed when fully paid)
 *   reject()  → REJECTED
 *   refund()  → PARTIALLY_REFUNDED / REFUNDED (invoice recalculated)
 *   reconcile() attaches a verified, unmatched payment to an invoice.
 */
class PaymentService
{
    public function __construct(
        private InvoiceService $invoices,
        private SubscriptionService $subscriptions,
        private GatewayManager $gateways,
        private Notifier $notifier,
        private AuditLogger $audit,
    ) {}

    public function record(array $data, ?User $actor, string $source = 'admin'): Payment
    {
        $invoice = isset($data['invoice_id']) ? SubscriptionInvoice::findOrFail($data['invoice_id']) : null;
        if ($invoice && $invoice->businessid !== $data['businessid']) {
            throw new RuntimeException(__('The invoice belongs to another business.'));
        }
        if ($invoice && ! $invoice->isOutstanding()) {
            throw new RuntimeException(__('This invoice is not awaiting payment.'));
        }
        if (! empty($data['provider_reference']) && Payment::where('provider_reference', $data['provider_reference'])
            ->where('provider', $data['provider'] ?? null)
            ->whereNotIn('status', [Payment::REJECTED, Payment::FAILED])->exists()) {
            throw new RuntimeException(__('A payment with this provider reference has already been recorded.'));
        }

        $payment = DB::transaction(function () use ($data, $actor, $source) {
            $payment = Payment::create([
                'reference' => 'TMP-'.bin2hex(random_bytes(8)),
                'businessid' => $data['businessid'],
                'invoice_id' => $data['invoice_id'] ?? null,
                'method' => $data['method'],
                'provider' => $data['provider'] ?? null,
                'provider_reference' => $data['provider_reference'] ?? null,
                'payer_name' => $data['payer_name'] ?? null,
                'payer_phone' => $data['payer_phone'] ?? null,
                'amount' => round((float) $data['amount'], 2),
                'paid_at' => $data['paid_at'] ?? now(),
                'notes' => $data['notes'] ?? null,
                'status' => Payment::PENDING,
                'source' => $source,
                'recorded_by' => $actor?->id,
            ]);
            $payment->update(['reference' => 'PAY-'.now()->format('Ymd').'-'.str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT)]);

            $result = $this->gateways->driver($payment->method === 'gateway' ? ($data['gateway'] ?? 'manual') : 'manual')->initiate($payment);
            if ($result->status === GatewayResult::FAILED) {
                $payment->update(['status' => Payment::FAILED, 'rejection_reason' => $result->message]);
            }

            return $payment;
        });

        $this->audit->log('payment.recorded', $payment, new: $payment->only(['reference', 'amount', 'method', 'provider', 'provider_reference', 'invoice_id']),
            meta: ['source' => $source], businessid: $payment->businessid, userId: $actor?->id);
        $this->notifier->toPlatform('payments.verify', new PaymentSubmitted($payment));

        return $payment;
    }

    /** Staff verification against the bank / mobile-money statement. */
    public function verify(Payment $payment, ?User $actor, ?string $note = null): Payment
    {
        $becamePaid = false;
        DB::transaction(function () use ($payment, $actor, $note, &$becamePaid) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== Payment::PENDING) {
                throw new RuntimeException(__('Only pending payments can be verified.'));
            }
            $locked->update([
                'status' => Payment::VERIFIED,
                'verified_by' => $actor?->id,
                'verified_at' => now(),
                'receipt_number' => 'RCT-'.now()->format('Ymd').'-'.str_pad((string) $locked->id, 6, '0', STR_PAD_LEFT),
                'notes' => trim(($locked->notes ? $locked->notes."\n" : '').($note ? 'Verified: '.$note : '')) ?: null,
            ]);
            $payment->setRawAttributes($locked->getAttributes(), true);

            if ($payment->invoice) {
                $becamePaid = $this->invoices->recalculate($payment->invoice);
            }
        });

        if ($becamePaid) {
            $this->subscriptions->invoicePaid($payment->invoice->fresh(), $actor);
        }

        $this->audit->log('payment.verified', $payment, ['status' => Payment::PENDING], ['status' => Payment::VERIFIED, 'receipt' => $payment->receipt_number],
            businessid: $payment->businessid, userId: $actor?->id);
        $this->notifier->toBusinessOwner($payment->businessid, new PaymentReceived($payment));

        return $payment;
    }

    public function reject(Payment $payment, ?User $actor, string $reason): Payment
    {
        if ($payment->status !== Payment::PENDING) {
            throw new RuntimeException(__('Only pending payments can be rejected.'));
        }
        $payment->update(['status' => Payment::REJECTED, 'rejection_reason' => $reason, 'verified_by' => $actor?->id, 'verified_at' => now()]);
        $this->audit->log('payment.rejected', $payment, ['status' => Payment::PENDING], ['status' => Payment::REJECTED], ['reason' => $reason],
            businessid: $payment->businessid, userId: $actor?->id);
        $this->notifier->toBusinessOwner($payment->businessid, new PaymentFailed($payment));

        return $payment;
    }

    /**
     * Gateway callback/status query. Confirms ONLY when the driver positively
     * confirms and the amount matches; otherwise leaves it pending or marks failed.
     */
    public function confirmFromGateway(Payment $payment, GatewayResult $result): Payment
    {
        if ($payment->status !== Payment::PENDING) {
            return $payment;
        }
        if ($result->status === GatewayResult::FAILED) {
            $payment->update(['status' => Payment::FAILED, 'rejection_reason' => $result->message, 'meta' => $result->raw ?: null]);
            $this->notifier->toBusinessOwner($payment->businessid, new PaymentFailed($payment));

            return $payment;
        }
        if (! $result->isConfirmed()) {
            return $payment;
        }
        if ($result->amount === null || abs($result->amount - (float) $payment->amount) > 0.009) {
            $payment->update(['notes' => trim($payment->notes."\nGateway amount mismatch: ".$result->amount)]);

            return $payment;
        }

        $payment->update(['provider_reference' => $result->providerReference ?? $payment->provider_reference, 'meta' => $result->raw ?: null]);

        return $this->verify($payment, null, 'Confirmed by '.$payment->method.' gateway');
    }

    public function checkWithGateway(Payment $payment, string $gateway = 'manual'): Payment
    {
        return $this->confirmFromGateway($payment, $this->gateways->driver($gateway)->verify($payment));
    }

    public function refund(Payment $payment, float $amount, string $reason, ?string $reference, ?User $actor): PaymentRefund
    {
        $amount = round($amount, 2);
        $refund = DB::transaction(function () use ($payment, $amount, $reason, $reference, $actor) {
            $locked = Payment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            if (! in_array($locked->status, [Payment::VERIFIED, Payment::PARTIALLY_REFUNDED], true)) {
                throw new RuntimeException(__('Only verified payments can be refunded.'));
            }
            if ($amount <= 0 || $amount > $locked->netAmount() + 0.001) {
                throw new RuntimeException(__('Refund amount must be between 0 and the remaining paid amount (TZS :v1).', ['v1' => number_format($locked->netAmount(),2)]));
            }

            $refund = PaymentRefund::create([
                'payment_transaction_id' => $locked->id, 'amount' => $amount, 'reason' => $reason,
                'refund_reference' => $reference, 'method' => $locked->method, 'recorded_by' => $actor?->id, 'refunded_at' => now(),
            ]);
            $refunded = round((float) $locked->refunded_amount + $amount, 2);
            $locked->update([
                'refunded_amount' => $refunded,
                'status' => $refunded >= (float) $locked->amount ? Payment::REFUNDED : Payment::PARTIALLY_REFUNDED,
            ]);
            $payment->setRawAttributes($locked->getAttributes(), true);

            if ($locked->invoice) {
                $this->invoices->recalculate($locked->invoice);
            }

            return $refund;
        });

        $this->audit->log('payment.refunded', $payment, new: ['amount' => $amount, 'status' => $payment->status], meta: ['reason' => $reason, 'reference' => $reference],
            businessid: $payment->businessid, userId: $actor?->id);

        return $refund;
    }

    /** Attach a verified payment that was recorded without (or against the wrong) invoice. */
    public function reconcile(Payment $payment, SubscriptionInvoice $invoice, ?User $actor): void
    {
        if (! in_array($payment->status, Payment::COLLECTED, true)) {
            throw new RuntimeException(__('Only verified payments can be reconciled.'));
        }
        if ($payment->businessid !== $invoice->businessid) {
            throw new RuntimeException(__('Payment and invoice belong to different businesses.'));
        }
        if ($invoice->status === SubscriptionInvoice::VOID) {
            throw new RuntimeException(__('Cannot reconcile against a void invoice.'));
        }

        $old = $payment->invoice;
        $becamePaid = DB::transaction(function () use ($payment, $invoice, $actor, $old) {
            $payment->update(['invoice_id' => $invoice->id, 'reconciled_at' => now(), 'reconciled_by' => $actor?->id]);
            if ($old && $old->id !== $invoice->id) {
                $this->invoices->recalculate($old);
            }

            return $this->invoices->recalculate($invoice);
        });

        if ($becamePaid) {
            $this->subscriptions->invoicePaid($invoice->fresh(), $actor);
        }
        $this->audit->log('payment.reconciled', $payment, ['invoice_id' => $old?->id], ['invoice_id' => $invoice->id],
            businessid: $payment->businessid, userId: $actor?->id);
    }
}
