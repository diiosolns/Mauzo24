<?php

namespace App\Services\Onboarding;

use App\Models\BankInfo;
use App\Models\Business;
use App\Models\Dropdown;
use App\Models\ItemFamily;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Operations\BusinessSettings;
use App\Services\Rbac\BusinessAuthorizer;
use App\Support\Legacy\TransactionTypes;

/**
 * "Getting started" checklist for a new business, shown on the dashboard. Every step is worked out
 * from the business's real data, so it ticks itself as the owner sets things up.
 *
 * Shown to the owner (or anyone with settings.manage) until every required step is done or the
 * owner hides it, and only for new businesses (created in the last 60 days, or no sale yet).
 */
final class GettingStarted
{
    public const SETTING = 'onboarding.dismissed';

    public function __construct(private BusinessSettings $settings, private BusinessAuthorizer $authorizer) {}

    /** @return array{steps: list<array>, done: int, total: int, percent: int}|null */
    public function for(Business $business, User $user, bool $force = false): ?array
    {
        $bid = $business->businessid;
        $isOwner = (int) $business->userid === (int) $user->id;
        if (! $isOwner && ! $this->authorizer->has($user, 'settings.manage', $bid)) {
            return null;
        }
        if (! $force && $this->settings->get($bid, self::SETTING, false)) {
            return null;
        }

        $hasSale = Transaction::where('businessid', $bid)->whereIn('type', TransactionTypes::SALE_ALIASES)->exists();
        $isNew = ! $hasSale || ($business->created_at && $business->created_at->gt(now()->subDays(60)));
        if (! $force && ! $isNew) {
            return null;
        }

        $steps = [
            ['key' => 'profile', 'done' => filled($business->phone) && filled($business->city), 'icon' => 'ni-building',
                'title' => __('Complete your business details'), 'text' => __('Phone number, town and address appear on receipts, invoices and reports.'),
                'actions' => [[__('Edit business'), route('business.index')]]],
            ['key' => 'categories', 'done' => ItemFamily::where('businessid', $bid)->where('cat', 'Product')->exists(), 'icon' => 'ni-folder',
                'title' => __('Create product categories'), 'text' => __('Group what you sell (e.g. Drinks, Food, Stationery) to filter stock and reports.'),
                'actions' => [[__('Add categories'), route('itemfamily.index')]]],
            ['key' => 'products', 'done' => Product::where('businessid', $bid)->exists(), 'icon' => 'ni-package',
                'title' => __('Add your products and opening stock'), 'text' => __('Enter each product with its buying price, selling price and the quantity you have today — or import them all from a CSV file.'),
                'actions' => [[__('Add a product'), route('product.add')], [__('Import CSV'), route('imports.show', 'products')]]],
            ['key' => 'income', 'done' => Dropdown::where('businessid', $bid)->whereIn('cat', ['Source', 'Service', 'Income'])->exists(), 'icon' => 'ni-wallet-in',
                'title' => __('Add your income sources'), 'text' => __('Services you charge for and other income (e.g. repairs, delivery, commission), so they can be recorded and reported.'),
                'actions' => [[__('Add income sources'), route('service.index')]]],
            ['key' => 'expenses', 'done' => Dropdown::where('businessid', $bid)->where('cat', 'Reason')->exists(), 'icon' => 'ni-wallet-out',
                'title' => __('Add your expense reasons'), 'text' => __('Rent, salaries, transport, electricity… Expenses are grouped by these reasons in your reports.'),
                'actions' => [[__('Add expense reasons'), route('service.index')]]],
            ['key' => 'accounts', 'done' => BankInfo::where('businessid', $bid)->exists(), 'icon' => 'ni-building',
                'title' => __('Set up your cash, bank and mobile money accounts'), 'text' => __('Where money is kept (till, bank, M-Pesa…), with today\'s balances, so every payment is tracked.'),
                'actions' => [[__('Add accounts'), route('ops.accounts.index')]]],
            ['key' => 'staff', 'optional' => true, 'done' => User::where('businessid', $bid)->where('id', '<>', $business->userid)->exists(), 'icon' => 'ni-users',
                'title' => __('Add your employees (optional)'), 'text' => __('Give cashiers and managers their own sign-in and only the access they need.'),
                'actions' => [[__('Add employees'), route('employee.index')]]],
            ['key' => 'sale', 'done' => $hasSale, 'icon' => 'ni-cart',
                'title' => __('Record your first sale'), 'text' => __('Use the point of sale. Stock, cash and the dashboard update immediately.'),
                'actions' => [[__('Open point of sale'), route('ops.pos')]]],
        ];
        $required = array_filter($steps, fn ($s) => empty($s['optional']));
        $done = count(array_filter($required, fn ($s) => $s['done']));
        if (! $force && $done === count($required)) {
            return null;   // all set: the guide disappears by itself
        }

        return ['steps' => $steps, 'done' => $done, 'total' => count($required), 'percent' => (int) round($done / max(1, count($required)) * 100)];
    }

    public function dismiss(string $businessid, User $user): void
    {
        $this->settings->set($businessid, [self::SETTING => true], $user->id);
    }
}
