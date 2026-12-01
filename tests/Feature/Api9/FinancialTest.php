<?php

/*
 * Phase 9 — financial writes through the API: server-side rules, idempotency and safe retries.
 */

use App\Models\BankInfo;
use App\Models\Documents\Document;
use App\Models\Expense;
use App\Models\Transaction;
use App\Models\WakalaInfo;
use App\Models\WakalaTrans;

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness();
    $this->bid = $this->biz->businessid;
    $this->token = apiToken($this->owner);
    $this->product = productFor($this->biz, ['name' => 'Sukari', 'qnty' => 10, 'unitprice' => 1000, 'totalprice' => 10000, 'selling_price' => 1500]);
    app(\App\Services\Inventory\StockLedger::class)->recordOpening($this->product, $this->owner->id);
    $this->cash = BankInfo::create(['businessid' => $this->bid, 'userid' => $this->owner->id, 'bank' => 'Till', 'accno' => 'C1', 'accname' => 'Till',
        'balance' => 50000, 'acctype' => 'Cash', 'status' => 'Active', 'kind' => 'cash']);
});

function sale(array $over = []): array
{
    return $over + ['items' => [['product_id' => test()->product->id, 'qty' => 2, 'unit_price' => 1500]],
        'payments' => [['method' => 'cash', 'amount' => 3000, 'account_id' => test()->cash->id]], 'client_reference' => 'APP-001'];
}

test('financial writes require an Idempotency-Key', function () {
    $this->postJson('/api/v1/sales', sale(), bearer($this->token))->assertStatus(428)->assertJsonPath('code', 'idempotency_key_required');
    $this->postJson('/api/v1/sales', sale(), bearer($this->token, ['Idempotency-Key' => 'bad key!']))->assertStatus(400)->assertJsonPath('code', 'idempotency_key_invalid');
    expect(Transaction::count())->toBe(0);
});

test('a sale through the API uses the POS rules: stock, prices, payments and the account', function () {
    $r = $this->postJson('/api/v1/sales', sale(), idem($this->token))->assertCreated()
        ->assertJsonPath('data.amounttotal', 3000)->assertJsonPath('data.amountpaid', 3000)->assertJsonPath('data.source', 'api')
        ->assertJsonPath('data.lines.0.qty', 2)->assertJsonPath('meta.held_for_approval', false);
    expect((float) $this->product->fresh()->qnty)->toBe(8.0)->and((float) $this->cash->fresh()->balance)->toBe(53000.0)
        ->and($r->json('data.payments'))->toHaveCount(1);
    $this->getJson('/api/v1/sales/'.$r->json('data.transid'), bearer($this->token))->assertOk()->assertJsonPath('data.transid', $r->json('data.transid'));
});

test('retrying with the same key replays the first response and records nothing twice', function () {
    $key = 'sale-'.uniqid('', true);
    $first = $this->postJson('/api/v1/sales', sale(), idem($this->token, $key))->assertCreated();
    $second = $this->postJson('/api/v1/sales', sale(), idem($this->token, $key))->assertCreated()->assertHeader('Idempotent-Replayed', 'true');
    expect($second->json('data.transid'))->toBe($first->json('data.transid'))
        ->and(Transaction::where('businessid', $this->bid)->count())->toBe(1)
        ->and((float) $this->product->fresh()->qnty)->toBe(8.0)
        ->and((float) $this->cash->fresh()->balance)->toBe(53000.0);

    // Same key, different request: refused, nothing recorded.
    $this->postJson('/api/v1/sales', sale(['items' => [['product_id' => $this->product->id, 'qty' => 1, 'unit_price' => 1500]]]), idem($this->token, $key))
        ->assertStatus(409)->assertJsonPath('code', 'idempotency_key_reused');
    expect(Transaction::where('businessid', $this->bid)->count())->toBe(1);

    // Keys are per user: another user with the same key gets their own operation.
    $cashier = memberWithRole($this->biz, 'cashier');
    $t2 = apiToken($cashier, 'cashier-device-01');
    $this->postJson('/api/v1/sales', sale(), idem($t2, $key))->assertCreated();
    expect(Transaction::where('businessid', $this->bid)->count())->toBe(2);
});

test('a retry while the first request is still running is refused with 409 in progress', function () {
    $body = sale();
    $sort = function (&$a) use (&$sort) {
        if (is_array($a)) {
            ksort($a);
            foreach ($a as &$v) {
                $sort($v);
            }
        }
    };
    $canon = $body;
    $sort($canon);
    $hash = hash('sha256', implode('|', ['POST', 'api/v1/sales', $this->bid, json_encode($canon)]));
    \Illuminate\Support\Facades\DB::table('api_idempotency_records')->insert(['user_id' => $this->owner->id, 'businessid' => $this->bid, 'idem_key' => 'in-flight-0001',
        'method' => 'POST', 'path' => 'api/v1/sales', 'request_hash' => $hash, 'status' => 'processing', 'expires_at' => now()->addDay(), 'created_at' => now(), 'updated_at' => now()]);

    $this->postJson('/api/v1/sales', $body, idem($this->token, 'in-flight-0001'))->assertStatus(409)
        ->assertJsonPath('code', 'idempotency_in_progress')->assertHeader('Retry-After', '2');
    expect(Transaction::count())->toBe(0);
});

test('validation and business-rule failures are not stored as successes and can be retried with a fix', function () {
    $key = 'stock-'.uniqid('', true);
    $this->postJson('/api/v1/sales', sale(['items' => [['product_id' => $this->product->id, 'qty' => 50, 'unit_price' => 1500]], 'payments' => [['method' => 'cash', 'amount' => 75000]]]), idem($this->token, $key))
        ->assertStatus(422)->assertJsonPath('code', 'insufficient_stock');
    expect(Transaction::count())->toBe(0)->and((float) $this->product->fresh()->qnty)->toBe(10.0);

    // Offline devices cannot bypass stock control: oversell is refused unless the business allows negative stock.
    $this->postJson('/api/v1/sales', sale(['items' => [['product_id' => $this->product->id, 'qty' => 11, 'unit_price' => 1500]], 'payments' => [['method' => 'cash', 'amount' => 16500]]]), idem($this->token))
        ->assertStatus(422)->assertJsonPath('code', 'insufficient_stock');

    // The failed key is not stored: the same key works once the request is corrected.
    $this->postJson('/api/v1/sales', sale(), idem($this->token, $key))->assertCreated();

    $this->postJson('/api/v1/sales', ['items' => []], idem($this->token))->assertStatus(422)->assertJsonPath('code', 'validation_failed');
});

test('expenses, income, account movements and transfers keep the ledgers right', function () {
    $this->postJson('/api/v1/expenses', ['expensename' => 'Rent', 'amount' => 20000, 'date' => now()->toDateString(), 'account_id' => $this->cash->id], idem($this->token))
        ->assertCreated()->assertJsonPath('data.approval', 'Accepted');
    expect((float) $this->cash->fresh()->balance)->toBe(30000.0);

    $this->postJson('/api/v1/expenses', ['expensename' => 'Big', 'amount' => 999999, 'date' => now()->toDateString(), 'account_id' => $this->cash->id], idem($this->token))
        ->assertStatus(422)->assertJsonPath('code', 'insufficient_balance');
    expect(Expense::count())->toBe(1);

    $this->postJson('/api/v1/income', ['description' => 'Rent received', 'amount' => 5000, 'account_id' => $this->cash->id], idem($this->token))->assertCreated();
    expect((float) $this->cash->fresh()->balance)->toBe(35000.0);

    $bank = BankInfo::create(['businessid' => $this->bid, 'userid' => $this->owner->id, 'bank' => 'NMB', 'accno' => 'B1', 'accname' => 'Bank', 'balance' => 0, 'acctype' => 'Current', 'status' => 'Active', 'kind' => 'bank']);
    $this->postJson('/api/v1/accounts/transfers', ['from_account_id' => $this->cash->id, 'to_account_id' => $bank->id, 'amount' => 10000], idem($this->token))->assertCreated();
    $this->postJson('/api/v1/accounts/'.$this->cash->id.'/transactions', ['direction' => 'out', 'amount' => 1000, 'category' => 'drawings'], idem($this->token))
        ->assertCreated()->assertJsonPath('meta.account_balance', 24000);
    expect((float) $bank->fresh()->balance)->toBe(10000.0);
    $this->getJson('/api/v1/accounts/'.$this->cash->id.'/transactions', bearer($this->token))->assertOk()->assertJsonCount(4, 'data');

    $exp = Expense::first();
    $this->postJson('/api/v1/expenses/'.$exp->id.'/reverse', ['reason' => 'Entered twice'], idem($this->token))->assertOk()->assertJsonPath('data.reversal_reason', 'Entered twice');
    expect((float) $this->cash->fresh()->balance)->toBe(44000.0);
});

test('customer payments, purchases, supplier payments and inventory adjustments', function () {
    $customer = customerFor($this->biz);
    $customer->forceFill(['credit_limit' => 100000])->save();
    $credit = $this->postJson('/api/v1/sales', ['customer_id' => $customer->id, 'items' => [['product_id' => $this->product->id, 'qty' => 2, 'unit_price' => 1500]]], idem($this->token))->assertCreated();
    expect($credit->json('data.balance'))->toEqual(3000);
    $this->postJson('/api/v1/customers/'.$customer->id.'/payments', ['amount' => 5000, 'method' => 'cash'], idem($this->token))->assertStatus(422)->assertJsonPath('code', 'business_rule');
    $this->postJson('/api/v1/customers/'.$customer->id.'/payments', ['amount' => 1000, 'method' => 'cash', 'account_id' => $this->cash->id], idem($this->token))
        ->assertCreated()->assertJsonPath('data.balance', 2000);

    $supplier = customerFor($this->biz, 'Supplier');
    $p = $this->postJson('/api/v1/purchases', ['supplier_id' => $supplier->id, 'lines' => [['product_id' => $this->product->id, 'qty' => 5, 'unit_cost' => 900]]], idem($this->token))
        ->assertCreated()->assertJsonPath('data.amounttotal', 4500);
    expect((float) $this->product->fresh()->qnty)->toBe(13.0);
    $this->postJson('/api/v1/suppliers/'.$supplier->id.'/payments', ['amount' => 4500, 'method' => 'cash', 'account_id' => $this->cash->id], idem($this->token))
        ->assertCreated()->assertJsonPath('data.balance', 0);
    $this->getJson('/api/v1/purchases/'.$p->json('data.transid'), bearer($this->token))->assertOk()->assertJsonPath('data.balance', 0);

    $this->postJson('/api/v1/inventory/adjustments', ['product_id' => $this->product->id, 'type' => 'damaged', 'qty' => 1, 'reason' => 'Broken bag'], idem($this->token))
        ->assertCreated()->assertJsonPath('meta.product_qnty', 12);
    $this->getJson('/api/v1/stock-movements?filter[product_id]='.$this->product->id.'&sort=-created_at', bearer($this->token))->assertOk()
        ->assertJsonPath('data.0.movement_type', 'damaged');
});

test('documents: quotation → invoice → payment receipt; PDF download', function () {
    $customer = customerFor($this->biz);
    $q = $this->postJson('/api/v1/documents', ['doc_type' => 'quotation', 'party_id' => $customer->id, 'issue_date' => now()->toDateString(),
        'lines' => [['product_id' => $this->product->id, 'qty' => 2, 'unit_price' => 1500]], 'issue' => true], idem($this->token))
        ->assertCreated()->assertJsonPath('data.status', 'issued')->assertJsonPath('data.total', 3000);
    $inv = $this->postJson('/api/v1/documents/'.$q->json('data.id').'/convert', ['target' => 'invoice'], idem($this->token))->assertCreated()->assertJsonPath('data.doc_type', 'invoice');
    $this->postJson('/api/v1/documents/'.$inv->json('data.id').'/issue', [], idem($this->token))->assertOk()->assertJsonPath('data.status', 'issued');
    $this->postJson('/api/v1/documents/'.$inv->json('data.id').'/payments', ['amount' => 3000, 'method' => 'cash', 'account_id' => $this->cash->id], idem($this->token))
        ->assertCreated()->assertJsonPath('data.doc_type', 'payment_receipt')->assertJsonPath('meta.invoice.balance', 0);
    $this->getJson('/api/v1/invoices', bearer($this->token))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/quotations', bearer($this->token))->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/v1/receipts', bearer($this->token))->assertOk()->assertJsonCount(1, 'data');
    $pdf = $this->get('/api/v1/documents/'.$inv->json('data.id').'/pdf', bearer($this->token))->assertOk()->assertHeader('Content-Type', 'application/pdf');
    expect(substr($pdf->getContent(), 0, 4))->toBe('%PDF');
    expect(Document::count())->toBe(3)->and((float) $this->product->fresh()->qnty)->toBe(8.0);
});

test('wakala: e-float is checked on cash-in; duplicates are prevented', function () {
    $agent = WakalaInfo::create(['businessid' => $this->bid, 'userid' => $this->owner->id, 'operator' => 'M-Pesa', 'agentno' => '1', 'agentname' => 'A', 'capital' => 10000, 'balance' => 1000, 'service' => 'M-Pesa', 'status' => 'Active']);
    $this->postJson('/api/v1/wakala/transactions', ['agent_id' => $agent->id, 'type' => 'Cash-In', 'amount' => 5000, 'transdate' => now()->toDateString()], idem($this->token))
        ->assertStatus(422)->assertJsonPath('code', 'insufficient_balance');
    $key = 'wk-'.uniqid();
    $this->postJson('/api/v1/wakala/transactions', ['agent_id' => $agent->id, 'type' => 'Cash-Out', 'amount' => 2000, 'transdate' => now()->toDateString()], idem($this->token, $key))->assertCreated();
    $this->postJson('/api/v1/wakala/transactions', ['agent_id' => $agent->id, 'type' => 'Cash-Out', 'amount' => 2000, 'transdate' => now()->toDateString()], idem($this->token, $key))->assertCreated();
    expect(WakalaTrans::count())->toBe(1)->and((float) $agent->fresh()->balance)->toBe(3000.0);
});

test('sale cancellation and returns through the API', function () {
    $s = $this->postJson('/api/v1/sales', sale(), idem($this->token))->assertCreated();
    $line = $s->json('data.lines.0.id');
    $this->postJson('/api/v1/sales/'.$s->json('data.transid').'/returns', ['lines' => [['line_id' => $line, 'qty' => 1]], 'reason' => 'Torn bag', 'settlement' => 'refund',
        'refund_method' => 'cash', 'refund_account_id' => $this->cash->id], idem($this->token))->assertCreated()->assertJsonPath('data.category', 'Return');
    expect((float) $this->product->fresh()->qnty)->toBe(9.0)->and((float) $this->cash->fresh()->balance)->toBe(51500.0);
    $s2 = $this->postJson('/api/v1/sales', sale(), idem($this->token))->assertCreated();
    $this->postJson('/api/v1/sales/'.$s2->json('data.transid').'/cancel', ['reason' => 'Customer left'], idem($this->token))->assertOk()->assertJsonPath('data.status', 'Cancelled');
    expect((float) $this->product->fresh()->qnty)->toBe(9.0);
});
