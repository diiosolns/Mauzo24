<?php

/*
 * Subscription expiry enforcement without relying on the cron job, paying while read-only,
 * and reconciliation of subscription payments against provider statements.
 */

use App\Models\AuditLog;
use App\Models\Customer;
use App\Models\Platform\BusinessSubscription as Sub;
use App\Models\Platform\PaymentStatement;
use App\Models\Platform\PaymentStatementLine as Line;
use App\Models\Platform\PaymentTransaction as Payment;
use App\Models\Platform\SubscriptionInvoice;
use App\Services\Platform\PlatformSettings;
use Illuminate\Http\UploadedFile;

beforeEach(function () {
    seedPlans();
    [$this->owner, $this->biz] = ownerWithBusiness();
    $this->bid = $this->biz->businessid;
    $this->settings = app(PlatformSettings::class);
});

function statementCsv(string $content): UploadedFile
{
    return UploadedFile::fake()->createWithContent('mpesa-statement.csv', $content);
}

/** A pending payment as an owner would submit it from Billing. */
function pendingPayment(string $bid, float $amount, string $ref, ?int $invoiceId = null): Payment
{
    return payments()->record(['businessid' => $bid, 'invoice_id' => $invoiceId, 'method' => 'mobile_money', 'provider' => 'mpesa',
        'provider_reference' => $ref, 'amount' => $amount, 'paid_at' => now()->subDay()], null, 'owner');
}

test('an ended trial or paid period is enforced on the next request even if the scheduler never ran', function () {
    $this->settings->set('subscriptions.enforcement', 'enforce');
    $this->settings->set('subscriptions.grace_days', 3);
    $trial = subscriptions()->startTrial($this->bid);
    $trial->update(['ends_at' => now()->subMinute()]);                      // cron has not run: still "trial"

    $this->actingAs($this->owner)->post(route('customer.store'), ['name' => 'Blocked', 'type' => 'Customer'])->assertRedirect(route('billing.index'));
    expect($trial->fresh()->status)->toBe(Sub::EXPIRED)
        ->and(Customer::where('name', 'Blocked')->exists())->toBeFalse()
        ->and($trial->events()->where('event', 'trial_expired')->count())->toBe(1);
    $this->get(route('sales.index'))->assertOk()->assertSee('read-only');    // reading still works

    // A paid subscription long overdue passes through grace straight to expired in one step.
    [$owner2, $biz2] = ownerWithBusiness();
    $paid = activePaidSubscription($biz2, 'basic');
    $paid->update(['ends_at' => now()->subDays(10)]);
    $this->actingAs($owner2)->post(route('customer.store'), ['name' => 'Late', 'type' => 'Customer'])->assertRedirect(route('billing.index'));
    expect($paid->fresh()->status)->toBe(Sub::EXPIRED)
        ->and($paid->events()->pluck('event')->all())->toContain('grace_started', 'expired');

    // Within the grace period writes still work.
    [$owner3, $biz3] = ownerWithBusiness();
    $graced = activePaidSubscription($biz3, 'basic');
    $graced->update(['ends_at' => now()->subDay()]);
    $this->actingAs($owner3)->post(route('customer.store'), ['name' => 'In grace', 'type' => 'Customer'])->assertRedirect(route('customer.index'));
    expect($graced->fresh()->status)->toBe(Sub::GRACE);

    // The scheduler finds nothing left to do for these, and never double-counts.
    expect(subscriptions()->processLifecycle())->toMatchArray(['trials_expired' => 0, 'expired' => 0]);
});

test('a read-only (expired) business can still choose a plan and submit its payment', function () {
    $this->settings->set('subscriptions.enforcement', 'enforce');
    $trial = subscriptions()->startTrial($this->bid);
    $trial->update(['status' => Sub::EXPIRED, 'ends_at' => now()->subDay()]);
    $this->actingAs($this->owner);

    $this->post(route('billing.request'), ['plan_price_id' => planPrice('basic')->id])->assertSessionHas('success');
    $invoice = SubscriptionInvoice::where('businessid', $this->bid)->sole();
    $this->post(route('billing.payments.store'), ['invoice_id' => $invoice->id, 'method' => 'mobile_money', 'provider' => 'mpesa',
        'provider_reference' => 'RENEW123', 'amount' => (float) $invoice->amount, 'paid_at' => now()->toDateTimeString()])
        ->assertRedirect(route('billing.index'));
    expect(Payment::where('provider_reference', 'RENEW123')->value('status'))->toBe('pending');

    // Other writes stay blocked.
    $this->post(route('customer.store'), ['name' => 'Still blocked', 'type' => 'Customer'])->assertRedirect(route('billing.index'));
});

test('the platform dashboard warns when expired businesses are not blocked', function () {
    $sub = subscriptions()->startTrial($this->bid);
    $sub->update(['status' => Sub::EXPIRED]);
    $admin = platformUser('super_admin');

    $this->settings->set('subscriptions.enforcement', 'warn');
    $this->actingAs($admin)->get(route('platform.dashboard'))->assertOk()->assertSee('1 business(es) have an expired or suspended subscription but can still record sales', false);
    $this->settings->set('subscriptions.enforcement', 'enforce');
    $this->get(route('platform.dashboard'))->assertDontSee('can still record sales');
});

test('a statement is matched by reference and amount; confirming verifies payments, applies them to invoices and renews', function () {
    $req = subscriptions()->requestPlan($this->bid, planPrice('basic'), $this->owner);
    $invoice = $req['invoice'];
    [, $biz2] = ownerWithBusiness();
    $exact = pendingPayment($this->bid, (float) $invoice->amount, 'QK11 AA22', $invoice->id);  // spaces are ignored
    $noInvoice = pendingPayment($biz2->businessid, 15000, 'QK33BB44');
    $req2 = subscriptions()->requestPlan($biz2->businessid, planPrice('basic'), null);
    $wrong = pendingPayment($biz2->businessid, 9000, 'QK55CC66');
    $notOnStatement = pendingPayment($biz2->businessid, 5000, 'QK99ZZ99');
    $finance = platformUser('finance');
    $amount = number_format((float) $invoice->amount, 2);

    $csv = "M-PESA STATEMENT\nCustomer Name: Mauzo24 Ltd\n"
        ."Receipt No.,Completion Time,Details,Paid In,Withdrawn\n"
        .'qk11aa22,'.now()->subDay()->format('Y-m-d H:i:s').",Pay from 0754000111 - Neema,\"{$amount}\",\n"
        .'QK33BB44,'.now()->subDay()->format('d/m/Y H:i').",Lipa Namba,15000,\n"
        .'QK55CC66,'.now()->subDay()->format('Y-m-d').",Lipa Namba,10000,\n"
        .'QK77DD88,'.now()->subDay()->format('Y-m-d').",Unknown sender,7000,\n"
        .'QW00XX00,'.now()->subDay()->format('Y-m-d').",Withdrawal,,2000\n";
    $this->actingAs($finance)->post(route('platform.payments.statements.store'), ['provider' => 'mpesa', 'file' => statementCsv($csv)])
        ->assertRedirect()->assertSessionHas('success');

    $st = PaymentStatement::sole();
    $lines = $st->lines->keyBy('reference');
    expect($st->line_count)->toBe(4)                                            // the withdrawal is left out
        ->and($lines['qk11aa22']->status)->toBe(Line::MATCHED)->and($lines['qk11aa22']->payment_id)->toBe($exact->id)
        ->and($lines['QK33BB44']->status)->toBe(Line::MATCHED)
        ->and($lines['QK55CC66']->status)->toBe(Line::AMOUNT_MISMATCH)
        ->and($lines['QK77DD88']->status)->toBe(Line::UNMATCHED)
        ->and(Payment::where('status', 'pending')->count())->toBe(4);           // nothing verified before confirmation

    $html = $this->get(route('platform.payments.statements.show', $st))->assertOk()->getContent();
    expect($html)->toContain('QK99ZZ99')                                        // pending payment missing from the statement
        ->toContain('Record this payment')->toContain('Amount differs');

    $this->post(route('platform.payments.statements.confirm', $st))->assertSessionHas('success');
    expect($exact->fresh()->status)->toBe('verified')
        ->and($invoice->fresh()->status)->toBe('paid')
        ->and(subscriptions()->current($this->bid)->status)->toBe(Sub::ACTIVE)
        ->and($noInvoice->fresh()->status)->toBe('verified')
        ->and($noInvoice->fresh()->invoice_id)->toBe($req2['invoice']->id)     // applied to the oldest unpaid invoice
        ->and($wrong->fresh()->status)->toBe('pending')                         // differences are left for staff
        ->and($st->fresh()->confirmed_at)->not->toBeNull()->and($st->fresh()->verified_count)->toBe(2)
        ->and($exact->fresh()->meta['statement_id'])->toBe($st->id)
        ->and(AuditLog::where('event', 'payment.statement_confirmed')->exists())->toBeTrue();

    // Confirmed statements are closed.
    $this->post(route('platform.payments.statements.confirm', $st))->assertSessionHas('error');

    // The same lines uploaded again are flagged as duplicates, never counted twice.
    $this->post(route('platform.payments.statements.store'), ['provider' => 'mpesa', 'file' => statementCsv("reference,amount\nQK11AA22,{$invoice->amount}\nNEW001,500\n")]);
    $again = PaymentStatement::latest('id')->first()->lines->keyBy('reference');
    expect($again['QK11AA22']->status)->toBe(Line::DUPLICATE)->and($again['NEW001']->status)->toBe(Line::UNMATCHED);
});

test('unmatched lines can be linked, re-matched or ignored; bad files are rejected with a reason', function () {
    $finance = platformUser('finance');
    $this->actingAs($finance);
    $this->post(route('platform.payments.statements.store'), ['provider' => 'mpesa', 'file' => statementCsv("reference,amount,date\nLATE01,15000,2026-12-01\nTYPO02,8000,2026-12-01\nODD03,100,2026-12-01\n")]);
    $st = PaymentStatement::sole();
    $line = fn ($ref) => $st->lines()->where('reference', $ref)->first();

    // Recorded after the upload: "Match again" finds it.
    pendingPayment($this->bid, 15000, 'LATE01');
    $this->post(route('platform.payments.statements.rematch', $st))->assertSessionHas('success');
    expect($line('LATE01')->status)->toBe(Line::MATCHED);

    // Owner typed the reference wrongly: staff link it by the payment's own number.
    $typo = pendingPayment($this->bid, 8000, 'TYP0-02');
    $this->post(route('platform.payments.statements.link', [$st, $line('TYPO02')]), ['payment_reference' => $typo->reference])->assertSessionHas('success');
    expect($line('TYPO02')->payment_id)->toBe($typo->id)->and($line('TYPO02')->status)->toBe(Line::MATCHED);
    // …and cannot link the same payment twice.
    $this->post(route('platform.payments.statements.link', [$st, $line('ODD03')]), ['payment_reference' => $typo->reference])->assertSessionHas('error');

    $this->post(route('platform.payments.statements.ignore', [$st, $line('ODD03')]), ['reason' => 'Not a subscription payment'])->assertSessionHas('success');
    expect($line('ODD03')->status)->toBe(Line::IGNORED);

    // A line of another statement cannot be changed through this one.
    $this->post(route('platform.payments.statements.store'), ['provider' => 'crdb', 'file' => statementCsv("reference,amount\nB1,1000\n")]);
    $other = PaymentStatement::latest('id')->first();
    $this->post(route('platform.payments.statements.ignore', [$st, $other->lines()->first()]), ['reason' => 'x'])->assertNotFound();

    // Bad files.
    $this->post(route('platform.payments.statements.store'), ['provider' => 'mpesa', 'file' => statementCsv("name,value\nA,1\n")])->assertSessionHas('error');
    expect(session('error'))->toContain('No header row');
    $this->post(route('platform.payments.statements.store'), ['provider' => 'mpesa', 'file' => statementCsv("reference,amount\nX1,abc\n")]);
    expect(session('error'))->toContain('not a valid amount');
    $this->post(route('platform.payments.statements.store'), ['provider' => 'mpesa', 'file' => statementCsv("reference,amount\nX1,10\nx 1,20\n")]);
    expect(session('error'))->toContain('appears twice');
    expect(PaymentStatement::count())->toBe(2);

    $this->get(route('platform.payments.statements.template'))->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
    $this->get(route('platform.payments.statements.index'))->assertOk()->assertSee('Upload a statement')->assertSee('#'.$st->id);
});

test('statement reconciliation needs the payment permissions', function () {
    $this->actingAs($this->owner)->get(route('platform.payments.statements.index'))->assertForbidden();
    $viewer = platformUser('support');                                      // payments.view only
    $this->actingAs($viewer)->get(route('platform.payments.statements.index'))->assertOk()->assertDontSee('Upload a statement');
    $this->actingAs($viewer)->post(route('platform.payments.statements.store'), ['provider' => 'mpesa', 'file' => statementCsv("reference,amount\nA,1\n")])->assertForbidden();
});
