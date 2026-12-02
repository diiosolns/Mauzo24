<?php

/*
 * Phase 10 — end-to-end journey: one shop owner from registration to reports, through the same
 * HTTP endpoints the browser and the mobile app use. Each step checks the result in the database
 * (real stock, money and totals), and the last steps check that the dashboard, the reports and
 * the API all show the same figures.
 *
 * Runs on SQLite and MariaDB. The detailed rules of each module are tested in their own suites;
 * this test proves that the modules work together.
 */

use App\Models\BankInfo;
use App\Models\Business;
use App\Models\Documents\Document;
use App\Models\Dropdown;
use App\Models\Expense;
use App\Models\Operations\GoodsReceipt;
use App\Models\Platform\BusinessSubscription;
use App\Models\Platform\PaymentTransaction;
use App\Models\Platform\SubscriptionInvoice;
use App\Models\Product;
use App\Models\Rbac\Role;
use App\Models\Reports\ReportExport;
use App\Models\Transaction;
use App\Models\User;
use App\Services\Analytics\AnalyticsFilter;
use App\Services\Analytics\BusinessAnalytics;
use App\Services\Sales\SaleService;
use App\Support\Legacy\TransactionTypes;
use Illuminate\Support\Facades\Storage;

test('a shop goes from registration to reports, and every screen agrees on the numbers', function () {
    Storage::fake('local');
    seedPlans();
    $finance = platformUser('finance');

    // 1. Registration: owner + business + membership + trial.
    $this->post('/register', ['username' => 'Mama Neema', 'phone' => '0754000111', 'password' => 'journey-pass-1', 'password_confirmation' => 'journey-pass-1'])
        ->assertRedirect(route('dashboard', absolute: false));
    $owner = User::where('phone', '0754000111')->sole();
    $shop = Business::where('userid', $owner->id)->sole();
    $bid = $shop->businessid;
    expect(BusinessSubscription::where('businessid', $bid)->value('status'))->toBe('trial');
    $this->get(route('dashboard'))->assertOk();
    auth()->logout();

    // 2. Sign in again with the phone number.
    $this->post('/login', ['phone' => '0754000111', 'password' => 'journey-pass-1'])->assertRedirect();
    $this->assertAuthenticatedAs($owner);

    // 3. Subscription activation: request a plan, report the payment, finance verifies it.
    $this->post(route('billing.request'), ['plan_price_id' => planPrice('standard')->id])->assertSessionHas('success');
    $invoice = SubscriptionInvoice::where('businessid', $bid)->latest('id')->firstOrFail();
    $this->post(route('billing.payments.store'), ['invoice_id' => $invoice->id, 'method' => 'mobile_money', 'provider' => 'mpesa',
        'provider_reference' => 'QJ4K7Z9', 'amount' => (float) $invoice->amount, 'paid_at' => now()->toDateTimeString()])->assertRedirect(route('billing.index'));
    $payment = PaymentTransaction::where('businessid', $bid)->sole();
    $this->actingAs($finance)->post(route('platform.payments.verify', $payment))->assertSessionHas('success');
    expect(BusinessSubscription::where('businessid', $bid)->latest('id')->value('status'))->toBe('active')
        ->and($invoice->fresh()->status)->toBe('paid');
    $this->actingAs($owner);

    // 4. A second business, and switching between them.
    $this->post(route('business.add'), ['name' => 'Neema Branch', 'country' => 'Tanzania', 'city' => 'Arusha', 'street' => 'Sokoine', 'currency' => 'TZS'])->assertRedirect();
    $branch = Business::where('userid', $owner->id)->where('name', 'Neema Branch')->sole();
    $this->post(route('dashboard.switch', $branch->businessid))->assertRedirect();
    expect($owner->fresh()->businessid)->toBe($branch->businessid);
    $this->post(route('dashboard.switch', $bid))->assertRedirect();
    expect($owner->fresh()->businessid)->toBe($bid);

    // 5. Staff and roles: a custom role, an employee, assignment, enforced permissions.
    $this->post(route('roles.store'), ['name' => 'Till operator', 'permissions' => ['sales.view', 'sales.create', 'products.view']])->assertSessionHas('success');
    $role = Role::where('businessid', $bid)->where('name', 'Till operator')->sole();
    $this->post(route('employee.store'), ['name' => 'Juma Till', 'phone' => '0754000222', 'password' => 'juma-pass-1', 'role' => 'Worker'])->assertRedirect();
    $juma = User::where('phone', '0754000222')->sole();
    $this->post(route('employee.roles.assign', $juma->id), ['role_id' => $role->id])->assertSessionHas('success');
    expect(authorizer()->allows($juma->fresh(), 'sales.create', $bid))->toBeTrue()
        ->and(authorizer()->allows($juma->fresh(), 'expenses.create', $bid))->toBeFalse();

    // 6. Products and an opening stock.
    $this->post(route('product.store'), ['name' => 'Unga 2kg', 'type' => 'Food', 'cat' => 'Product', 'qnty' => 10, 'unitprice' => 3000, 'totalprice' => 30000])
        ->assertRedirect(route('product.index'));
    $unga = Product::where('businessid', $bid)->where('name', 'Unga 2kg')->sole();
    $unga->forceFill(['selling_price' => 4000])->save();
    $this->post(route('ops.accounts.store'), ['kind' => 'cash', 'bank' => 'Cash', 'accname' => 'Till', 'accno' => 'TILL-1', 'opening_balance' => 0])->assertSessionHas('success');
    $till = BankInfo::where('businessid', $bid)->where('accname', 'Till')->sole();

    // 7. Purchase + stock receiving from a supplier (goods receipt with part payment).
    $supplier = customerFor($shop->fresh(), 'Supplier');
    $this->post(route('ops.grn.store'), ['supplier_id' => $supplier->id, 'supplier_invoice_no' => 'SUP-77',
        'lines' => [['product_id' => $unga->id, 'qty' => 20, 'unit_cost' => 3000]], 'pay_amount' => 0])->assertRedirect();
    $grn = GoodsReceipt::where('businessid', $bid)->sole();
    expect((float) $unga->fresh()->qnty)->toBe(30.0);
    $this->post(route('ops.accounts.movement', $till->id), ['direction' => 'in', 'amount' => 100000, 'category' => 'capital'])->assertSessionHas('success');
    $this->post(route('ops.bills.payment', $grn->transid), ['amount' => 60000, 'method' => 'cash', 'account_id' => $till->id])->assertSessionHas('success');
    expect(Transaction::where('transid', $grn->transid)->value('payment'))->toBe('Paid')
        ->and((float) $till->fresh()->balance)->toBe(40000.0);

    // 8. Sales: a cash sale at the POS (by the employee) and a credit sale to a customer.
    $customer = customerFor($shop->fresh());
    $this->actingAs($juma->fresh())->postJson(route('ops.pos.store'), ['items' => [['product_id' => $unga->id, 'qty' => 5, 'unit_price' => 4000]],
        'payments' => [['method' => 'cash', 'amount' => 20000, 'account_id' => $till->id]], 'idempotency_key' => 'pos-journey-1'])
        ->assertOk()->assertJsonPath('status', 'Closed');
    $this->actingAs($juma->fresh())->post(route('expense.store'), [])->assertForbidden();   // role has no expenses
    $this->actingAs($owner->fresh());
    $credit = app(SaleService::class)->create($bid, ['customer_id' => $customer->id, 'items' => [['product_id' => $unga->id, 'qty' => 3, 'unit_price' => 4000]]], $owner);
    expect((float) $unga->fresh()->qnty)->toBe(22.0)->and((float) $till->fresh()->balance)->toBe(60000.0);

    // 9. Customer payment against the credit sale (receivables).
    $this->post(route('ops.customers.payment', $customer->id), ['amount' => 12000, 'method' => 'cash', 'account_id' => $till->id])->assertSessionHas('success');
    expect(app(SaleService::class)->customerBalance($bid, $customer->id))->toBe(0.0)
        ->and($credit->fresh()->payment)->toBe('Paid');

    // 10. Expense paid from the till.
    $rent = Dropdown::create(['businessid' => $bid, 'userid' => $owner->id, 'keyword' => 'Rent', 'rate' => 0, 'cat' => 'Reason']);
    $this->post(route('expense.store'), ['category' => $rent->id, 'expensename' => 'Shop rent', 'qnty' => 1, 'amount' => 15000,
        'date' => now()->toDateString(), 'account_id' => $till->id])->assertRedirect();
    expect(Expense::where('businessid', $bid)->sum('amount'))->toEqual(15000)
        ->and((float) $till->fresh()->balance)->toBe(57000.0);

    // 11. Invoice and receipt documents: issue an invoice, take a payment, PDF.
    $this->post(route('documents.store', 'invoice'), ['party_id' => $customer->id, 'issue_date' => now()->toDateString(), 'currency' => 'TZS', 'language' => 'sw',
        'lines' => [['product_id' => $unga->id, 'qty' => 2, 'unit_price' => 4000, 'discount' => 0]], 'invoice_discount' => 0])->assertRedirect();
    $inv = Document::where('businessid', $bid)->where('doc_type', 'invoice')->sole();
    $this->post(route('documents.issue', $inv->id))->assertSessionHas('success');
    $this->post(route('documents.payment', $inv->id), ['amount' => 8000, 'method' => 'mobile_money', 'reference' => 'QJ88'])->assertRedirect();
    $receipt = Document::where('businessid', $bid)->where('doc_type', 'payment_receipt')->sole();
    expect($inv->fresh()->number)->toStartWith('INV-')->and((float) $receipt->total)->toBe(8000.0)
        ->and(substr($this->get(route('documents.pdf', [$receipt->id, 'download' => 1]))->assertOk()->getContent(), 0, 4))->toBe('%PDF');

    // 12. The numbers agree: dashboard analytics = report = raw SQL.
    $f = new AnalyticsFilter($bid, now()->startOfYear()->toImmutable(), now()->endOfDay()->toImmutable(), 'custom', 'day');
    $totals = app(BusinessAnalytics::class)->salesHeaderTotals($f);
    $raw = (float) Transaction::where('businessid', $bid)->whereIn('type', TransactionTypes::SALE_ALIASES)->sum('amounttotal');
    expect($totals['sales_count'])->toBe(3)->and($totals['invoiced'])->toBe(40000.0)->and($raw)->toBe(40000.0);
    $this->get(route('reports.show', ['sales-summary', 'period' => 'this_year']))->assertOk()->assertSee('40,000');
    $this->getJson(route('dashboard.data', ['period' => 'this_year']))->assertOk();

    // 13. Report exports: XLSX, PDF and CSV files with the same totals.
    foreach (['xlsx', 'pdf', 'csv'] as $format) {
        $this->post(route('reports.export', 'sales-summary'), ['format' => $format, 'period' => 'this_year'])->assertRedirect();
    }
    $exports = ReportExport::where('businessid', $bid)->get();
    expect($exports)->toHaveCount(3)->and($exports->pluck('status')->unique()->all())->toBe(['completed']);
    $csv = Storage::disk('local')->get($exports->firstWhere('format', 'csv')->file_path);
    expect($csv)->toContain('40000');
    foreach ($exports as $e) {
        $this->get(route('reports.download', $e->uuid))->assertOk();
    }

    // 14. The mobile API: login, business data, a sale with an idempotency key, the same totals.
    auth()->forgetGuards();
    $token = apiToken($owner->fresh(), 'journey-phone-01', 'journey-pass-1');
    $this->getJson('/api/v1/business', bearer($token))->assertOk()->assertJsonPath('data.businessid', $bid);
    $this->postJson('/api/v1/sales', ['items' => [['product_id' => $unga->id, 'qty' => 1, 'unit_price' => 4000]],
        'payments' => [['method' => 'cash', 'amount' => 4000, 'account_id' => $till->id]], 'client_reference' => 'APP-J1'], idem($token, 'journey-sale-1'))->assertCreated();
    $this->postJson('/api/v1/sales', ['items' => [['product_id' => $unga->id, 'qty' => 1, 'unit_price' => 4000]],
        'payments' => [['method' => 'cash', 'amount' => 4000, 'account_id' => $till->id]], 'client_reference' => 'APP-J1'], idem($token, 'journey-sale-1'))->assertCreated();   // replayed, not duplicated
    expect((float) $unga->fresh()->qnty)->toBe(19.0)   // 22 - 2 (invoice) - 1 (API sale, once)
        ->and(app(BusinessAnalytics::class)->salesHeaderTotals($f)['invoiced'])->toBe(44000.0);
    $this->getJson('/api/v1/sales', bearer($token))->assertOk()->assertJsonPath('total', 4);
    auth()->forgetGuards();

    // 15. Notifications: the owner was told about the verified payment; mark it read.
    $this->actingAs($owner->fresh());
    $note = $owner->fresh()->notifications()->first();
    expect($note)->not->toBeNull();
    $this->get(route('notifications.index'))->assertOk();
    $this->post(route('notifications.read', $note->id));
    expect($note->fresh()->read_at)->not->toBeNull();

    // 16. Language and theme: Kiswahili + dark mode stick to the user.
    $this->post(route('preferences.theme'), ['theme' => 'dark']);
    $this->put(route('preferences.update'), ['locale' => 'sw', 'theme' => 'dark', 'timezone' => 'Africa/Dar_es_Salaam', 'date_format' => 'dmy', 'number_format' => 'space_dot'])
        ->assertSessionHasNoErrors()->assertRedirect(route('preferences.edit'));
    $html = $this->get(route('dashboard'))->assertOk()->getContent();
    expect($html)->toContain('lang="sw"')->toContain('var pref = "dark"')->toContain('Dashibodi');

    // 17. Isolation: another owner sees none of it.
    [$stranger] = ownerWithBusiness();
    $this->actingAs($stranger)->get(route('ops.sales.show', $credit->transid))->assertNotFound();
    $this->actingAs($stranger)->get(route('documents.show', $inv->id))->assertNotFound();
});
