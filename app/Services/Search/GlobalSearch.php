<?php

namespace App\Services\Search;

use App\Models\Customer;
use App\Models\Documents\Document;
use App\Models\Product;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Rbac\BusinessAuthorizer;
use App\Services\Subscriptions\FeatureGate;
use App\Support\Legacy\TransactionTypes;

/**
 * Phase 8 — global search in the top navigation.
 *
 * Searches only inside the ACTIVE business and only the record types the user may open
 * (same permission and plan-feature rules as the target pages), so a result never links
 * to a page that would refuse the user.
 */
class GlobalSearch
{
    public const PER_GROUP = 6;

    public function __construct(private BusinessAuthorizer $authorizer, private FeatureGate $features) {}

    /**
     * @return array<int, array{group: string, label: string, items: array<int, array{title: string, subtitle: string, url: string, icon: string}>}>
     */
    public function search(User $user, string $businessid, string $term, int $limit = self::PER_GROUP): array
    {
        $term = trim($term);
        if (mb_strlen($term) < 2) {
            return [];
        }
        $like = '%'.addcslashes($term, '%_\\').'%';
        $groups = [];
        $can = fn (array $perms) => $this->authorizer->allowsAny($user, $perms, $businessid);
        $feature = fn (string $f) => $this->features->allows($businessid, $f);

        if ($can(['inventory.view'])) {
            $items = Product::where('businessid', $businessid)
                ->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('barcode', 'like', $like))
                ->orderBy('name')->limit($limit)->get(['id', 'name', 'barcode', 'qnty', 'unit'])
                ->map(fn ($p) => [
                    'title' => (string) $p->name,
                    'subtitle' => trim(($p->barcode ? $p->barcode.' · ' : '').__('On hand').': '.\App\Support\Prefs::number($p->qnty, 2).' '.($p->unit ?? '')),
                    'url' => route('product.show', $p->id),
                    'icon' => 'ni-package',
                ])->all();
            $groups[] = ['group' => 'products', 'label' => __('Products'), 'items' => $items];
        }

        $canCustomers = $can(['customers.manage', 'sales.view']);
        $canSuppliers = $can(['suppliers.manage', 'purchases.view']);
        if ($canCustomers || $canSuppliers) {
            $types = array_merge($canCustomers ? ['Customer'] : [], $canSuppliers ? ['Supplier'] : []);
            $items = Customer::where('businessid', $businessid)
                ->whereIn('type', $types)
                ->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('phone', 'like', $like)->orWhere('email', 'like', $like))
                ->orderBy('name')->limit($limit)->get(['id', 'name', 'phone', 'type'])
                ->map(fn ($c) => [
                    'title' => (string) $c->name,
                    'subtitle' => trim(__($c->type).($c->phone ? ' · '.$c->phone : '')),
                    'url' => route('customer.show', $c->id),
                    'icon' => $c->type === 'Supplier' ? 'ni-truck' : 'ni-user',
                ])->all();
            $groups[] = ['group' => 'customers', 'label' => __('Customers & Suppliers'), 'items' => $items];
        }

        if ($can(['sales.view']) && $feature('module.sales')) {
            $items = Transaction::query()->from('transactions as t')
                ->leftJoin('customer as c', fn ($j) => $j->on('c.id', '=', 't.customerid')->where('c.businessid', '=', $businessid))
                ->where('t.businessid', $businessid)
                ->whereIn('t.type', TransactionTypes::SALE_ALIASES)
                ->where(fn ($q) => $q->where('t.transid', 'like', $like)->orWhere('c.name', 'like', $like)->orWhere('t.transname', 'like', $like))
                ->orderByDesc('t.id')->limit($limit)
                ->get(['t.transid', 't.transdate', 't.amounttotal', 't.status', 'c.name as customer_name'])
                ->map(fn ($t) => [
                    'title' => __('Sale').' #'.$t->transid,
                    'subtitle' => trim(\App\Support\Prefs::date($t->transdate).' · '.\App\Support\Prefs::money($t->amounttotal).($t->customer_name ? ' · '.$t->customer_name : '').($t->status ? ' · '.__($t->status) : '')),
                    'url' => route('ops.sales.show', $t->transid),
                    'icon' => 'ni-cart',
                ])->all();
            $groups[] = ['group' => 'sales', 'label' => __('Sales'), 'items' => $items];
        }

        if ($can(['documents.view']) && $feature('module.sales')) {
            $items = Document::where('businessid', $businessid)
                ->where(fn ($q) => $q->where('number', 'like', $like)->orWhere('reference', 'like', $like))
                ->orderByDesc('id')->limit($limit)->get()
                ->map(fn ($d) => [
                    'title' => trim(__((string) ($d->typeConfig('label') ?? $d->doc_type)).' '.($d->number ?: __('Draft'))),
                    'subtitle' => trim(($d->issue_date ? \App\Support\Prefs::date($d->issue_date).' · ' : '').\App\Support\Prefs::money($d->total).' · '.__((string) (config('documents.statuses.'.$d->status.'.label') ?? ucfirst((string) $d->status)))),
                    'url' => route('documents.show', $d),
                    'icon' => 'ni-file-text',
                ])->all();
            $groups[] = ['group' => 'documents', 'label' => __('Documents'), 'items' => $items];
        }

        return array_values(array_filter($groups, fn ($g) => $g['items'] !== []));
    }
}
