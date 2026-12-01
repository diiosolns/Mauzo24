<?php

namespace App\Services\Finance;

use App\Models\Dropdown;
use App\Models\Operations\IncomeEntry;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Operations\DocumentNumbers;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Other income (Phase 5): money earned outside sales (rent received, interest,
 * commissions, grants…). Categories are `dropdown` rows with cat = 'Income'.
 * Income is counted in analytics as "other income" and can be received into
 * a cash / bank / mobile-money account.
 */
class IncomeService
{
    public const CATEGORY = 'Income';

    public function __construct(private AccountLedger $accounts, private DocumentNumbers $numbers, private AuditLogger $audit) {}

    public function record(string $businessid, array $data, User $user): IncomeEntry
    {
        if ((float) $data['amount'] <= 0) {
            throw new RuntimeException(__('Amount must be greater than zero.'));
        }
        if (! empty($data['category_id']) && ! Dropdown::where('businessid', $businessid)->where('cat', self::CATEGORY)->whereKey($data['category_id'])->exists()) {
            throw new RuntimeException(__('Income category not found.'));
        }

        return DB::transaction(function () use ($businessid, $data, $user) {
            $entry = IncomeEntry::create([
                'businessid' => $businessid, 'income_number' => DocumentNumbers::placeholder(), 'category_id' => $data['category_id'] ?? null,
                'description' => $data['description'], 'amount' => round((float) $data['amount'], 2), 'account_id' => $data['account_id'] ?? null,
                'customer_id' => $data['customer_id'] ?? null, 'received_date' => $data['received_date'] ?? now()->toDateString(),
                'reference' => $data['reference'] ?? null, 'status' => 'active', 'user_id' => $user->id,
            ]);
            $this->numbers->assign($entry, 'income_number', 'INC');
            if ($entry->account_id) {
                $this->accounts->post($businessid, $entry->account_id, 'in', (float) $entry->amount, [
                    'category' => 'income', 'reference_type' => 'income', 'reference_id' => $entry->id,
                    'remarks' => $entry->income_number.' · '.$entry->description, 'date' => $entry->received_date->toDateString(),
                ]);
            }
            $this->audit->log('income.recorded', $entry, new: $entry->only(['income_number', 'description', 'amount', 'account_id']));

            return $entry;
        });
    }

    public function reverse(IncomeEntry $entry, User $user, string $reason): IncomeEntry
    {
        return DB::transaction(function () use ($entry, $user, $reason) {
            $entry = IncomeEntry::whereKey($entry->id)->lockForUpdate()->firstOrFail();
            if ($entry->status !== 'active') {
                throw new RuntimeException(__('This income entry has already been reversed.'));
            }
            $this->accounts->reverseReference($entry->businessid, 'income', $entry->id);
            $entry->update(['status' => 'reversed', 'reversed_by' => $user->id, 'reversed_at' => now(), 'reversal_reason' => $reason]);
            $this->audit->log('income.reversed', $entry, ['status' => 'active'], ['status' => 'reversed'], meta: ['reason' => $reason]);

            return $entry;
        });
    }

    public function categories(string $businessid)
    {
        return Dropdown::where('businessid', $businessid)->where('cat', self::CATEGORY)->orderBy('keyword')->get();
    }
}
