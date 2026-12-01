<?php

namespace App\Services\Specialized;

use App\Models\Asset;
use App\Models\Operations\AssetEvent;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Finance\AccountLedger;
use App\Support\Legacy\LegacyMoney;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Asset register (Phase 5): straight-line depreciation, revaluation and
 * disposal. Legacy money columns are varchar; values are parsed with
 * LegacyMoney and written back as plain numbers.
 */
class AssetService
{
    public function __construct(private AccountLedger $accounts, private AuditLogger $audit) {}

    public static function cost(Asset $a): float
    {
        return LegacyMoney::parse($a->buying_price) * max(1, (int) $a->qnty);
    }

    public static function bookValue(Asset $a): float
    {
        return LegacyMoney::parse($a->current_value);
    }

    /** Straight-line book value today: cost − (cost − salvage) × years used / useful life (never below salvage). */
    public static function depreciatedValue(Asset $a, ?\DateTimeInterface $at = null): ?float
    {
        if (! $a->useful_life_years || (float) $a->useful_life_years <= 0) {
            return null;
        }
        try {
            $acquired = \Carbon\Carbon::parse($a->acquired_date);
        } catch (\Throwable) {
            return null;
        }
        $years = max(0.0, $acquired->floatDiffInYears($at ?? now()));
        $cost = self::cost($a);
        $salvage = (float) ($a->salvage_value ?? 0);
        $value = $cost - ($cost - $salvage) * min(1.0, $years / (float) $a->useful_life_years);

        return round(max($salvage, $value), 2);
    }

    /** Bring the book value to the straight-line value (records the depreciation charge). */
    public function depreciate(Asset $asset, User $user): AssetEvent
    {
        $target = self::depreciatedValue($asset);
        if ($target === null) {
            throw new RuntimeException(__('Set the useful life (years) to depreciate this asset.'));
        }

        return $this->changeValue($asset, $target, 'depreciated', 'Straight-line depreciation', $user);
    }

    public function revalue(Asset $asset, float $value, string $note, User $user): AssetEvent
    {
        return $this->changeValue($asset, $value, 'revalued', $note, $user);
    }

    /** Dispose (sell / scrap): optional proceeds into an account; gain or loss vs book value is recorded. */
    public function dispose(Asset $asset, float $proceeds, string $reason, User $user, ?int $accountId = null, ?string $date = null): AssetEvent
    {
        return DB::transaction(function () use ($asset, $proceeds, $reason, $user, $accountId, $date) {
            $asset = Asset::where('businessid', $asset->businessid)->whereKey($asset->id)->lockForUpdate()->firstOrFail();
            if ($asset->status === 'Disposed') {
                throw new RuntimeException(__('This asset has already been disposed of.'));
            }
            $book = self::bookValue($asset);
            $asset->forceFill(['status' => 'Disposed', 'disposed_at' => $date ?? now()->toDateString(), 'disposal_value' => $proceeds,
                'disposal_reason' => $reason, 'current_value' => '0', 'working_status' => 'Not working'])->save();
            if ($proceeds > 0 && $accountId) {
                $this->accounts->post($asset->businessid, $accountId, 'in', $proceeds, ['category' => 'asset_disposal', 'reference_type' => 'asset', 'reference_id' => $asset->id,
                    'remarks' => 'Disposal of '.$asset->name]);
            }
            $event = AssetEvent::create(['businessid' => $asset->businessid, 'asset_id' => $asset->id, 'event' => 'disposed', 'amount' => round($proceeds - $book, 2),
                'value_before' => $book, 'value_after' => 0, 'note' => $reason.' · proceeds '.number_format($proceeds, 2).' · '.($proceeds >= $book ? 'gain' : 'loss').' '.number_format(abs($proceeds - $book), 2),
                'user_id' => $user->id, 'created_at' => now()]);
            $this->audit->log('asset.disposed', $asset, ['book_value' => $book], ['proceeds' => $proceeds], meta: ['reason' => $reason]);

            return $event;
        });
    }

    private function changeValue(Asset $asset, float $value, string $event, string $note, User $user): AssetEvent
    {
        if ($asset->status === 'Disposed') {
            throw new RuntimeException(__('Disposed assets cannot be revalued.'));
        }
        if ($value < 0) {
            throw new RuntimeException(__('Value cannot be negative.'));
        }

        return DB::transaction(function () use ($asset, $value, $event, $note, $user) {
            $before = self::bookValue($asset);
            $asset->forceFill(['current_value' => (string) round($value, 2)])->save();
            $this->audit->log('asset.'.$event, $asset, ['current_value' => $before], ['current_value' => $value]);

            return AssetEvent::create(['businessid' => $asset->businessid, 'asset_id' => $asset->id, 'event' => $event, 'amount' => round($value - $before, 2),
                'value_before' => $before, 'value_after' => round($value, 2), 'note' => $note, 'user_id' => $user->id, 'created_at' => now()]);
        });
    }
}
