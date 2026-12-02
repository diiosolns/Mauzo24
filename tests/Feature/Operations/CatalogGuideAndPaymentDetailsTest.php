<?php

/*
 * Products vs product categories pages, the dashboard "Getting started" guide, and the
 * platform payment details shown on Billing.
 */

use App\Models\AuditLog;
use App\Models\BankInfo;
use App\Models\Dropdown;
use App\Models\ItemFamily;
use App\Models\Platform\PlatformPaymentAccount;
use App\Models\Platform\SubscriptionInvoice;
use App\Models\Product;
use App\Services\Inventory\StockLedger;
use App\Services\Operations\BusinessSettings;
use App\Services\Sales\SaleService;

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness();
    $this->bid = $this->biz->businessid;
});

test('the categories page lists categories only, with product counts, add, rename and guarded delete', function () {
    ItemFamily::create(['businessid' => $this->bid, 'userid' => $this->owner->id, 'type' => 'Drinks', 'cat' => 'Product']);
    $empty = ItemFamily::create(['businessid' => $this->bid, 'userid' => $this->owner->id, 'type' => 'Empty one', 'cat' => 'Product']);
    productFor($this->biz, ['name' => 'Soda', 'type' => 'Drinks']);
    productFor($this->biz, ['name' => 'Juice', 'type' => 'drinks']);
    productFor($this->biz, ['name' => 'Old item', 'type' => 'Legacy group']);   // used by a product, not in the list
    $this->actingAs($this->owner);

    $html = $this->get(route('itemfamily.index'))->assertOk()->getContent();
    expect($html)->toContain('Drinks')->toContain('Empty one')->toContain('Legacy group')->toContain('Not in list')
        ->not->toContain('>Soda<')                                     // products are not listed here
        ->toContain(route('product.index', ['category' => 'Drinks']));

    $this->post(route('itemfamily.store'), ['type' => 'drinks'])->assertSessionHas('error');   // duplicate (any case)
    $this->post(route('itemfamily.store'), ['type' => 'Stationery'])->assertSessionHas('success');

    $drinks = ItemFamily::where('businessid', $this->bid)->where('type', 'Drinks')->sole();
    $this->delete(route('itemfamily.destroy', $drinks->id))->assertSessionHas('error');        // still has products
    $this->put(route('itemfamily.update', $drinks->id), ['type' => 'Beverages'])->assertSessionHas('success');
    expect(Product::where('businessid', $this->bid)->where('type', 'Beverages')->count())->toBe(2);
    $this->delete(route('itemfamily.destroy', $empty->id))->assertSessionHas('success');
    expect(ItemFamily::find($empty->id))->toBeNull();

    // Another business's category cannot be renamed.
    [, $other] = ownerWithBusiness();
    $theirs = ItemFamily::create(['businessid' => $other->businessid, 'userid' => 1, 'type' => 'Theirs', 'cat' => 'Product']);
    $this->put(route('itemfamily.update', $theirs->id), ['type' => 'Mine'])->assertNotFound();
});

test('the products page lists products with filters, totals and the import option', function () {
    productFor($this->biz, ['name' => 'Soda', 'type' => 'Drinks', 'qnty' => 2, 'unitprice' => 500, 'reorder_level' => 5]);
    productFor($this->biz, ['name' => 'Rice', 'type' => 'Food', 'qnty' => 100, 'unitprice' => 2000]);
    productFor($this->biz, ['name' => 'Delivery', 'type' => '', 'cat' => 'Service', 'qnty' => 0, 'unitprice' => 0]);
    $this->actingAs($this->owner);

    $html = $this->get(route('product.index'))->assertOk()->getContent();
    expect($html)->toContain('Soda')->toContain('Rice')->toContain('Delivery')
        ->toContain(route('imports.show', 'products'))->toContain(route('itemfamily.index'))
        ->toContain('201,000');                                        // stock value 2×500 + 100×2000
    $this->get(route('product.index', ['category' => 'drinks']))->assertSee('Soda')->assertDontSee('>Rice<', false);
    $this->get(route('product.index', ['q' => 'ric']))->assertSee('Rice')->assertDontSee('>Soda<', false);
    $this->get(route('product.index', ['kind' => 'service']))->assertSee('Delivery')->assertDontSee('>Rice<', false);
    $this->get(route('product.index', ['category' => '__none']))->assertSee('Delivery')->assertDontSee('>Soda<', false);
    $this->get(route('product.add'))->assertOk()->assertSee(route('imports.show', 'products'), false);
    $this->get(route('sales.add'))->assertOk()->assertSee(route('imports.show', 'sales'), false);
    $this->get(route('purchases.add'))->assertOk()->assertSee(route('imports.show', 'purchases'), false);
});

test('a new business sees the getting-started guide; steps tick themselves and the owner can hide it', function () {
    $this->biz->forceFill(['phone' => '', 'city' => ''])->save();   // a brand-new business without details
    $this->actingAs($this->owner);
    $html = $this->get(route('dashboard'))->assertOk()->getContent();
    expect($html)->toContain('Let&#039;s set up your business')->toContain('0 of 7 done')
        ->toContain(route('imports.show', 'products'))->toContain(route('service.index'))->toContain(route('ops.accounts.index'));

    ItemFamily::create(['businessid' => $this->bid, 'userid' => $this->owner->id, 'type' => 'Food', 'cat' => 'Product']);
    productFor($this->biz);
    Dropdown::create(['businessid' => $this->bid, 'userid' => $this->owner->id, 'keyword' => 'Rent', 'rate' => 0, 'cat' => 'Reason']);
    Dropdown::create(['businessid' => $this->bid, 'userid' => $this->owner->id, 'keyword' => 'Repairs', 'rate' => 0, 'cat' => 'Source']);
    BankInfo::create(['businessid' => $this->bid, 'userid' => $this->owner->id, 'bank' => 'Cash', 'accno' => 'T', 'accname' => 'Till', 'balance' => 0, 'acctype' => 'Cash', 'status' => 'Active', 'kind' => 'cash']);
    $this->biz->forceFill(['phone' => '0754000111', 'city' => 'Dar es Salaam'])->save();
    expect($this->get(route('dashboard'))->getContent())->toContain('6 of 7 done');

    // An employee without settings access never sees it.
    $cashier = memberWithRole($this->biz, 'cashier');
    $this->actingAs($cashier)->get(route('dashboard'))->assertDontSee('set up your business');

    $this->actingAs($this->owner)->post(route('dashboard.guide.dismiss'))->assertRedirect(route('dashboard'));
    $this->get(route('dashboard'))->assertDontSee('set up your business');
    $this->get(route('dashboard', ['guide' => 1]))->assertSee('set up your business');   // reopened on request

    // Finished: the first sale completes the required steps and the guide disappears.
    app(BusinessSettings::class)->set($this->bid, ['onboarding.dismissed' => false]);
    $p = Product::where('businessid', $this->bid)->first();
    app(StockLedger::class)->recordOpening($p, $this->owner->id);
    app(SaleService::class)->create($this->bid, ['items' => [['product_id' => $p->id, 'qty' => 1, 'unit_price' => 100]], 'payments' => [['method' => 'cash', 'amount' => 100]]], $this->owner);
    $this->get(route('dashboard'))->assertDontSee('set up your business');
});

test('platform staff manage payment details; businesses see them on Billing and on unpaid invoices', function () {
    seedPlans();
    $finance = platformUser('finance');
    $this->actingAs($finance)->get(route('platform.payment-details.index'))->assertOk()->assertSee('No payment details yet');
    $this->post(route('platform.payment-details.store'), ['type' => 'lipa_namba', 'provider' => 'M-Pesa', 'account_number' => '5544332',
        'account_name' => 'MAUZO24 LTD', 'instructions' => 'Dial *150*00#', 'sort_order' => 1, 'is_active' => 1])->assertSessionHas('success');
    $this->post(route('platform.payment-details.store'), ['type' => 'bank', 'provider' => 'CRDB Bank', 'account_number' => '0150123456789',
        'account_name' => 'Mauzo24 Ltd', 'branch' => 'Kariakoo', 'swift_code' => 'CORUTZTZ', 'is_active' => 1])->assertSessionHas('success');
    $this->post(route('platform.payment-details.store'), ['type' => 'mobile_money', 'provider' => 'Airtel Money', 'account_number' => '0688000111',
        'account_name' => 'Mauzo24', 'is_active' => 0])->assertSessionHas('success');
    $this->post(route('platform.payment-details.store'), ['type' => 'paypal', 'provider' => 'x', 'account_number' => '1', 'account_name' => 'x'])->assertSessionHasErrors('type');
    expect(PlatformPaymentAccount::count())->toBe(3)->and(AuditLog::where('event', 'platform.payment_details_added')->count())->toBe(3);

    // Owner: Billing shows active details only.
    subscriptions()->requestPlan($this->bid, planPrice('standard'), $this->owner);
    $html = $this->actingAs($this->owner)->get(route('billing.index'))->assertOk()->getContent();
    expect($html)->toContain('How to pay')->toContain('5544332')->toContain('MAUZO24 LTD')->toContain('0150123456789')->toContain('CORUTZTZ')
        ->not->toContain('0688000111');
    $invoice = SubscriptionInvoice::where('businessid', $this->bid)->firstOrFail();
    $this->get(route('billing.invoice', $invoice))->assertOk()->assertSee('Where to pay')->assertSee('5544332');

    // Toggle, edit, delete.
    $lipa = PlatformPaymentAccount::where('account_number', '5544332')->sole();
    $this->actingAs($finance)->post(route('platform.payment-details.toggle', $lipa));
    expect($lipa->fresh()->is_active)->toBeFalse();
    $this->put(route('platform.payment-details.update', $lipa), ['type' => 'lipa_namba', 'provider' => 'M-Pesa', 'account_number' => '9988776', 'account_name' => 'MAUZO24 LTD', 'is_active' => 1]);
    expect($lipa->fresh()->account_number)->toBe('9988776')->and($lipa->fresh()->is_active)->toBeTrue();
    $this->delete(route('platform.payment-details.destroy', $lipa))->assertSessionHas('success');
    expect(PlatformPaymentAccount::find($lipa->id))->toBeNull();

    // Only staff with payment_details.manage.
    $this->actingAs(platformUser('support'))->get(route('platform.payment-details.index'))->assertForbidden();
    $this->actingAs($this->owner)->post(route('platform.payment-details.store'), ['type' => 'bank'])->assertForbidden();
});

test('product links open the stock card; old category links open the filtered product list', function () {
    $p = productFor($this->biz, ['name' => 'Soda', 'type' => 'Drinks']);
    $this->actingAs($this->owner);
    $this->get(route('product.show', $p->id))->assertRedirect(route('ops.stock.card', $p->id));
    $this->get(route('product.show', 'Drinks'))->assertRedirect(route('product.index', ['category' => 'Drinks']));
    [, $other] = ownerWithBusiness();
    $theirs = productFor($other);
    $this->get(route('product.show', $theirs->id))->assertNotFound();
});
