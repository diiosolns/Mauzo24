<?php

namespace App\Services\Payments;

use App\Models\Platform\PaymentStatement;
use App\Models\Platform\PaymentStatementLine as Line;
use App\Models\Platform\PaymentTransaction as Payment;
use App\Models\Platform\SubscriptionInvoice;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Reconciles recorded subscription payments against a provider statement (M-Pesa, Airtel Money,
 * bank…). Each statement line is matched to a payment by its transaction reference; the amount
 * must agree. Confirming a statement verifies the matched pending payments through
 * PaymentService (so invoices, renewals and notifications follow the normal rules) and applies
 * payments that have no invoice to the business's oldest outstanding invoice.
 */
class StatementReconciler
{
    public const MAX_LINES = 5000;

    /** Accepted column names (lower case, non-alphanumerics as "_"), first match wins. */
    private const ALIASES = [
        'reference' => ['reference', 'ref', 'receipt', 'receipt_no', 'receipt_number', 'transaction_id', 'transaction_reference',
            'transaction_ref', 'transaction_no', 'trans_id', 'txn_id', 'txn_ref', 'reference_no', 'reference_number'],
        'amount' => ['amount', 'paid_in', 'credit', 'credit_amount', 'deposit', 'deposits', 'amount_tzs', 'received'],
        'date' => ['date', 'transaction_date', 'completion_time', 'value_date', 'posting_date', 'paid_at', 'date_time', 'time', 'initiation_time'],
        'payer' => ['payer', 'payer_name', 'name', 'other_party', 'sender', 'sender_name', 'from', 'customer'],
        'phone' => ['phone', 'payer_phone', 'msisdn', 'sender_phone', 'phone_number', 'mobile'],
        'description' => ['description', 'details', 'narration', 'remarks', 'particulars', 'transaction_details'],
    ];

    public function __construct(private PaymentService $payments, private AuditLogger $audit) {}

    public static function template(): string
    {
        return "\xEF\xBB\xBF".implode("\r\n", [
            'date,reference,amount,payer,phone,description',
            '"# 2026-12-01 10:15,QK12AB34CD,30000,Neema Shop,0754000111,Lipa Namba payment (rows starting with # are ignored)"',
        ])."\r\n";
    }

    /** Parse, match and store a statement. Throws RuntimeException with a readable message on bad files. */
    public function import(UploadedFile $file, string $provider, User $actor): PaymentStatement
    {
        $rows = $this->read($file);
        $seen = [];
        $lines = [];
        foreach ($rows as [$lineNo, $r]) {
            $reference = trim((string) ($r['reference'] ?? ''));
            $rawAmount = trim((string) ($r['amount'] ?? ''));
            $amount = $this->number($rawAmount);
            if ($rawAmount === '' || ($reference === '' && ($amount === null || $amount <= 0))) {
                continue;                                     // withdrawals (empty "Paid in") and blank rows of a full statement
            }
            if ($reference === '') {
                throw new RuntimeException(__('Line :v1: the transaction reference is missing.', ['v1' => $lineNo]));
            }
            if ($amount === null) {
                throw new RuntimeException(__('Line :v1: ":v2" is not a valid amount.', ['v1' => $lineNo, 'v2' => $r['amount'] ?? '']));
            }
            if ($amount <= 0) {
                continue;                                     // money going out is not a subscription payment
            }
            $key = Line::key($reference);
            if (isset($seen[$key])) {
                throw new RuntimeException(__('Line :v1: reference :v2 appears twice in the file (first on line :v3).', ['v1' => $lineNo, 'v2' => $reference, 'v3' => $seen[$key]]));
            }
            $seen[$key] = $lineNo;
            $lines[] = [
                'line_no' => $lineNo, 'txn_date' => $this->date($r['date'] ?? '', $lineNo), 'reference' => mb_substr($reference, 0, 100),
                'reference_key' => mb_substr($key, 0, 100), 'amount' => round($amount, 2),
                'payer' => $this->text($r['payer'] ?? null, 150), 'phone' => $this->text($r['phone'] ?? null, 30),
                'description' => $this->text($r['description'] ?? null, 255),
            ];
        }
        if ($lines === []) {
            throw new RuntimeException(__('The file has no incoming payments to reconcile.'));
        }

        $statement = DB::transaction(function () use ($lines, $provider, $file, $actor) {
            $dates = collect($lines)->pluck('txn_date')->filter();
            $statement = PaymentStatement::create([
                'provider' => $provider, 'filename' => mb_substr($file->getClientOriginalName() ?: 'statement.csv', 0, 150),
                'period_from' => $dates->min()?->toDateString(), 'period_to' => $dates->max()?->toDateString(),
                'line_count' => count($lines), 'total_amount' => round(array_sum(array_column($lines, 'amount')), 2), 'uploaded_by' => $actor->id,
            ]);
            foreach ($lines as $l) {
                $line = new Line($l + ['payment_statement_id' => $statement->id, 'status' => Line::UNMATCHED]);
                $this->match($line);
                $line->save();
            }

            return $statement;
        });

        $this->audit->log('payment.statement_imported', $statement, new: $statement->counts() + ['lines' => $statement->line_count, 'total' => (float) $statement->total_amount],
            businessid: '', userId: $actor->id);

        return $statement;
    }

    /** Find the payment for a line: same reference (ignoring case and spaces) and not rejected. */
    public function match(Line $line): void
    {
        $earlier = Line::where('reference_key', $line->reference_key)->where('status', '!=', Line::IGNORED)
            ->when($line->payment_statement_id, fn ($q) => $q->where('payment_statement_id', '!=', $line->payment_statement_id))
            ->when($line->exists, fn ($q) => $q->whereKeyNot($line->id))->exists();
        if ($earlier) {
            $line->fill(['status' => Line::DUPLICATE, 'payment_id' => null]);

            return;
        }
        $payment = Payment::whereRaw("UPPER(REPLACE(provider_reference, ' ', '')) = ?", [$line->reference_key])
            ->whereNotIn('status', [Payment::REJECTED, Payment::FAILED])->orderBy('id')->first();
        $this->link($line, $payment);
    }

    /** Staff link a line to a payment by hand (by PAY-… reference or provider reference). */
    public function linkManually(Line $line, string $paymentRef, User $actor): void
    {
        $this->assertOpen($line->statement);
        $ref = trim($paymentRef);
        $payment = Payment::where(fn ($q) => $q->where('reference', $ref)
            ->orWhereRaw("UPPER(REPLACE(provider_reference, ' ', '')) = ?", [Line::key($ref)]))
            ->whereNotIn('status', [Payment::REJECTED, Payment::FAILED])->orderBy('id')->first();
        if (! $payment) {
            throw new RuntimeException(__('No payment with reference :v1 was found.', ['v1' => $ref]));
        }
        if (Line::where('payment_id', $payment->id)->whereKeyNot($line->id)->where('status', '!=', Line::IGNORED)->exists()) {
            throw new RuntimeException(__('Payment :v1 is already matched to another statement line.', ['v1' => $payment->reference]));
        }
        $this->link($line, $payment);
        $line->note = null;
        $line->save();
        $this->audit->log('payment.statement_line_linked', $payment, new: ['statement' => $line->payment_statement_id, 'line' => $line->line_no, 'status' => $line->status],
            businessid: $payment->businessid, userId: $actor->id);
    }

    public function ignore(Line $line, string $reason, User $actor): void
    {
        $this->assertOpen($line->statement);
        $line->update(['status' => Line::IGNORED, 'payment_id' => null, 'note' => mb_substr($reason, 0, 255)]);
        $this->audit->log('payment.statement_line_ignored', $line->statement, new: ['line' => $line->line_no, 'reference' => $line->reference, 'reason' => $reason],
            businessid: '', userId: $actor->id);
    }

    /** Re-run matching for lines that were not matched yet (payments may have been recorded since). */
    public function rematch(PaymentStatement $statement): int
    {
        $this->assertOpen($statement);
        $n = 0;
        foreach ($statement->lines()->whereIn('status', [Line::UNMATCHED, Line::AMOUNT_MISMATCH])->get() as $line) {
            $before = $line->status;
            $this->match($line);
            $line->save();
            $n += (int) ($before !== $line->status);
        }

        return $n;
    }

    /**
     * Confirm the statement: verify every pending payment on a matched line, then apply payments
     * that have no invoice to the business's oldest outstanding invoice. Lines that differ or have
     * no payment stay as they are, for staff to resolve.
     *
     * @return array{verified:int, allocated:int, already_verified:int, failed:list<string>}
     */
    public function confirm(PaymentStatement $statement, User $actor): array
    {
        $this->assertOpen($statement);
        $out = ['verified' => 0, 'allocated' => 0, 'already_verified' => 0, 'failed' => []];
        $note = __('Confirmed on statement #:v1 (:v2)', ['v1' => $statement->id, 'v2' => $statement->filename]);

        foreach ($statement->lines()->where('status', Line::MATCHED)->with('payment.invoice')->get() as $line) {
            $payment = $line->payment;
            try {
                if ($payment->status === Payment::PENDING) {
                    $this->payments->verify($payment, $actor, $note);
                    $out['verified']++;
                } else {
                    $out['already_verified']++;
                }
                $payment->refresh();
                if (! $payment->invoice_id && in_array($payment->status, Payment::COLLECTED, true)) {
                    $invoice = SubscriptionInvoice::where('businessid', $payment->businessid)
                        ->whereIn('status', SubscriptionInvoice::OUTSTANDING)->orderBy('id')->first();   // oldest first
                    if ($invoice) {
                        $this->payments->reconcile($payment, $invoice, $actor);
                        $out['allocated']++;
                    }
                }
                $meta = (array) $payment->fresh()->meta;
                $payment->forceFill(['meta' => $meta + ['statement_id' => $statement->id, 'statement_line' => $line->line_no]])->save();
                $line->update(['confirmed_at' => now()]);
            } catch (RuntimeException $e) {
                $out['failed'][] = __('Line :v1 (:v2): :v3', ['v1' => $line->line_no, 'v2' => $line->reference, 'v3' => $e->getMessage()]);
            }
        }

        $statement->update(['confirmed_at' => now(), 'confirmed_by' => $actor->id, 'verified_count' => $out['verified']]);
        $this->audit->log('payment.statement_confirmed', $statement, new: ['verified' => $out['verified'], 'allocated' => $out['allocated'],
            'failed' => count($out['failed'])], businessid: '', userId: $actor->id);

        return $out;
    }

    /** Pending payments from this provider in the statement period that no line accounts for. */
    public function missingFromStatement(PaymentStatement $statement): Collection
    {
        if (! $statement->period_from) {
            return collect();
        }

        return Payment::with('business')->where('status', Payment::PENDING)->where('provider', $statement->provider)
            ->whereBetween('paid_at', [$statement->period_from->copy()->startOfDay()->subDay(), $statement->period_to->copy()->endOfDay()->addDay()])
            ->whereNotIn('id', Line::whereNotNull('payment_id')->select('payment_id'))
            ->orderBy('paid_at')->limit(200)->get();
    }

    // ───────────────────────────── helpers ─────────────────────────────

    private function link(Line $line, ?Payment $payment): void
    {
        if (! $payment) {
            $line->fill(['status' => Line::UNMATCHED, 'payment_id' => null]);

            return;
        }
        $line->payment_id = $payment->id;
        $line->status = abs((float) $payment->amount - (float) $line->amount) < 0.01 ? Line::MATCHED : Line::AMOUNT_MISMATCH;
    }

    private function assertOpen(?PaymentStatement $statement): void
    {
        if ($statement?->confirmed_at) {
            throw new RuntimeException(__('This statement has already been confirmed.'));
        }
    }

    /** @return list<array{0:int, 1:array<string,string>}> */
    private function read(UploadedFile $file): array
    {
        if ($file->getSize() > 2 * 1024 * 1024) {
            throw new RuntimeException(__('The file is larger than 2 MB.'));
        }
        $text = (string) file_get_contents($file->getRealPath());
        if (str_starts_with($text, "\xEF\xBB\xBF")) {
            $text = substr($text, 3);
        } elseif (! mb_check_encoding($text, 'UTF-8')) {
            $text = mb_convert_encoding($text, 'UTF-8', 'Windows-1252');
        }
        $all = preg_split('/\r\n|\n|\r/', $text);
        $headerAt = null;
        foreach ($all as $i => $l) {                          // statements often start with a title block
            if (trim($l) !== '' && $this->headerMap($this->split($l, $this->delimiter($l))) !== null) {
                $headerAt = $i;
                break;
            }
            if ($i > 30) {
                break;
            }
        }
        if ($headerAt === null) {
            throw new RuntimeException(__('No header row with a reference column and an amount column was found. Use the template column names.'));
        }
        $delimiter = $this->delimiter($all[$headerAt]);
        $map = $this->headerMap($this->split($all[$headerAt], $delimiter));
        $rows = [];
        for ($i = $headerAt + 1; $i < count($all); $i++) {
            $raw = $all[$i];
            if (trim($raw) === '' || str_starts_with(ltrim($raw, "\" \t"), '#')) {
                continue;
            }
            $cells = $this->split($raw, $delimiter);
            $row = [];
            foreach ($map as $field => $index) {
                $row[$field] = trim((string) ($cells[$index] ?? ''));
            }
            $rows[] = [$i + 1, $row];
            if (count($rows) > self::MAX_LINES) {
                throw new RuntimeException(__('The file has more than :v1 lines. Split it into smaller files.', ['v1' => self::MAX_LINES]));
            }
        }

        return $rows;
    }

    /** @return array<string,int>|null */
    private function headerMap(array $cells): ?array
    {
        $names = array_map(fn ($c) => trim(preg_replace('/[^a-z0-9]+/', '_', mb_strtolower(trim((string) $c))), '_'), $cells);
        $map = [];
        foreach (self::ALIASES as $field => $aliases) {
            foreach ($aliases as $alias) {
                $i = array_search($alias, $names, true);
                if ($i !== false) {
                    $map[$field] = $i;
                    break;
                }
            }
        }

        return isset($map['reference'], $map['amount']) ? $map : null;
    }

    private function delimiter(string $line): string
    {
        return substr_count($line, ';') > substr_count($line, ',') ? ';' : (substr_count($line, "\t") > substr_count($line, ',') ? "\t" : ',');
    }

    private function split(string $line, string $delimiter): array
    {
        return str_getcsv($line, $delimiter, '"', '\\');
    }

    private function number(string $value): ?float
    {
        $v = preg_replace('/(TZS|TSH|SH)\.?/i', '', trim($value));
        $v = str_replace([' ', "\u{00A0}"], '', $v);
        if ($v === '') {
            return null;
        }
        if (preg_match('/^\(([\d.,]+)\)$/', $v, $m)) {           // (1,000) = negative in bank exports
            $v = '-'.$m[1];
        }
        if (preg_match('/^-?\d{1,3}(,\d{3})+(\.\d+)?$/', $v)) {
            $v = str_replace(',', '', $v);
        } elseif (preg_match('/^-?\d+,\d{1,2}$/', $v)) {
            $v = str_replace(',', '.', $v);
        }

        return is_numeric($v) ? (float) $v : null;
    }

    private function date(string $value, int $lineNo): ?Carbon
    {
        $value = trim($value);
        if ($value === '') {
            return null;
        }
        foreach (['Y-m-d H:i:s', 'Y-m-d H:i', 'Y-m-d', 'd/m/Y H:i:s', 'd/m/Y H:i', 'd/m/Y', 'd-m-Y H:i:s', 'd-m-Y H:i', 'd-m-Y', 'd.m.Y', 'd M Y', 'd M Y H:i'] as $f) {
            $d = \DateTime::createFromFormat('!'.$f, $value);
            if ($d && $d->format($f) === $value) {
                return Carbon::instance($d);
            }
        }
        try {
            return Carbon::parse($value);
        } catch (\Throwable) {
            throw new RuntimeException(__('Line :v1: ":v2" is not a valid date.', ['v1' => $lineNo, 'v2' => $value]));
        }
    }

    private function text(?string $value, int $max): ?string
    {
        $v = trim((string) $value);

        return $v === '' ? null : mb_substr($v, 0, $max);
    }
}
