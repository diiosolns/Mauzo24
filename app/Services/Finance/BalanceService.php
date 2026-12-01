<?php

namespace App\Services\Finance;

use App\Models\BankInfo;
use App\Models\WakalaInfo;
use App\Support\Legacy\LegacyMoney;
use RuntimeException;

/**
 * Running balances for bank accounts (bank_info.balance) and wakala agents
 * (wakala_info.balance). Both columns are single-precision FLOAT in production,
 * so values are rounded to 2 dp on write. Call inside DB::transaction().
 */
class BalanceService
{
    public function lockBankAccount(string $businessid, int|string $id): BankInfo
    {
        return BankInfo::forBusiness($businessid)->whereKey($id)->lockForUpdate()->firstOr(
            fn () => throw new RuntimeException(__('Bank account not found.'))
        );
    }

    public function lockAgent(string $businessid, int|string $id): WakalaInfo
    {
        return WakalaInfo::forBusiness($businessid)->whereKey($id)->lockForUpdate()->firstOr(
            fn () => throw new RuntimeException(__('Agent not found.'))
        );
    }

    public function credit(BankInfo|WakalaInfo $account, float $amount): void
    {
        $account->balance = LegacyMoney::round((float) $account->balance + $amount);
        $account->save();
    }

    /** @throws InsufficientBalance */
    public function debit(BankInfo|WakalaInfo $account, float $amount, string $message): void
    {
        if ((float) $account->balance < $amount) {
            throw new InsufficientBalance($message);
        }
        $account->balance = LegacyMoney::round((float) $account->balance - $amount);
        $account->save();
    }
}
