<?php

/*
 * Phase 9 — API security: business isolation, permissions, mass assignment, error hygiene,
 * rate limits and uploads.
 */

use App\Models\BankInfo;
use App\Models\Customer;
use App\Models\Expense;
use App\Models\Product;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness();
    [$this->otherOwner, $this->other] = ownerWithBusiness();
    $this->token = apiToken($this->owner);
});

test('records of another business are invisible: lists, reads, updates, deletes and payments', function () {
    $mine = productFor($this->biz, ['name' => 'Mine']);
    $theirs = productFor($this->other, ['name' => 'Theirs']);
    $theirCustomer = customerFor($this->other);
    $theirSupplier = customerFor($this->other, 'Supplier');
    $theirAccount = BankInfo::create(['businessid' => $this->other->businessid, 'userid' => $this->otherOwner->id, 'bank' => 'X', 'accno' => '1', 'accname' => 'X', 'balance' => 500, 'acctype' => 'Cash', 'status' => 'Active', 'kind' => 'cash']);
    $h = bearer($this->token);

    expect(collect($this->getJson('/api/v1/products', $h)->json('data'))->pluck('name')->all())->toBe(['Mine']);
    $this->getJson('/api/v1/products/'.$theirs->id, $h)->assertNotFound()->assertJsonPath('code', 'not_found');
    $this->putJson('/api/v1/products/'.$theirs->id, ['name' => 'Hacked'], $h)->assertNotFound();
    $this->deleteJson('/api/v1/products/'.$theirs->id, [], $h)->assertNotFound();
    $this->getJson('/api/v1/customers/'.$theirCustomer->id, $h)->assertNotFound();
    $this->postJson('/api/v1/customers/'.$theirCustomer->id.'/payments', ['amount' => 10, 'method' => 'cash'], idem($this->token))->assertNotFound();
    $this->postJson('/api/v1/suppliers/'.$theirSupplier->id.'/payments', ['amount' => 10, 'method' => 'cash'], idem($this->token))->assertNotFound();
    $this->getJson('/api/v1/accounts/'.$theirAccount->id, $h)->assertNotFound();
    $this->postJson('/api/v1/accounts/'.$theirAccount->id.'/transactions', ['direction' => 'out', 'amount' => 100, 'category' => 'withdrawal'], idem($this->token))->assertNotFound();

    // Using another business's ids inside a write is a validation error, never a cross-tenant write.
    $this->postJson('/api/v1/sales', ['customer_id' => $theirCustomer->id, 'items' => [['product_id' => $mine->id, 'qty' => 1, 'unit_price' => 100]]], idem($this->token))
        ->assertStatus(422)->assertJsonStructure(['errors' => ['customer_id']]);
    $this->postJson('/api/v1/sales', ['items' => [['product_id' => $theirs->id, 'qty' => 1, 'unit_price' => 100]]], idem($this->token))->assertStatus(422);
    expect(Product::find($theirs->id)->name)->toBe('Theirs')->and((float) $theirAccount->fresh()->balance)->toBe(500.0)
        ->and(\App\Models\Transaction::where('businessid', $this->other->businessid)->count())->toBe(0);

    // Sync never leaks other businesses either.
    $synced = collect($this->getJson('/api/v1/sync/products', $h)->json('data'))->pluck('name');
    expect($synced->contains('Theirs'))->toBeFalse();
});

test('permissions are enforced per endpoint and reported with the required permission', function () {
    $cashier = memberWithRole($this->biz, 'cashier');
    $t = apiToken($cashier, 'cashier-device-1');

    $this->getJson('/api/v1/expenses', bearer($t))->assertForbidden()->assertJsonPath('code', 'permission_denied')->assertJsonPath('required_permission', ['expenses.view']);
    $this->postJson('/api/v1/expenses', ['expensename' => 'Rent', 'amount' => 10, 'date' => now()->toDateString()], idem($t))->assertForbidden();
    $this->postJson('/api/v1/accounts/transfers', [], idem($t))->assertForbidden();
    $this->getJson('/api/v1/users', bearer($t))->assertForbidden();
    $this->postJson('/api/v1/inventory/adjustments', [], idem($t))->assertForbidden();
    $this->getJson('/api/v1/sync/expenses', bearer($t))->assertForbidden()->assertJsonPath('required_permission', ['expenses.view']);
    $this->getJson('/api/v1/sales', bearer($t))->assertOk();
    $this->getJson('/api/v1/permissions', bearer($t))->assertOk()->assertJsonPath('data.mine.roles', ['Sales Officer / Cashier']);

    // A suppliers-only write by a cashier is refused even through the shared customers endpoint.
    $this->postJson('/api/v1/customers', ['name' => 'S', 'type' => 'Supplier'], bearer($t))->assertForbidden();
});

test('plan features and read-only subscriptions are enforced in JSON', function () {
    seedPlans();
    activePaidSubscription($this->biz, 'basic');
    app(\App\Services\Subscriptions\FeatureGate::class)->forget();
    $wakalaAllowed = app(\App\Services\Subscriptions\FeatureGate::class)->allows($this->biz->businessid, 'module.wakala');
    $r = $this->getJson('/api/v1/wakala/transactions', bearer($this->token));
    $wakalaAllowed ? $r->assertOk() : $r->assertForbidden()->assertJsonPath('code', 'feature_not_in_plan');

    $sub = app(\App\Services\Subscriptions\FeatureGate::class)->subscription($this->biz->businessid);
    $sub->forceFill(['status' => 'expired', 'ends_at' => now()->subDays(40), 'grace_ends_at' => now()->subDays(30)])->save();
    app(\App\Services\Platform\PlatformSettings::class)->set('subscriptions.enforcement', 'enforce');
    app(\App\Services\Subscriptions\FeatureGate::class)->forget();
    $this->postJson('/api/v1/customers', ['name' => 'X', 'type' => 'Customer'], bearer($this->token))->assertStatus(402)->assertJsonPath('code', 'subscription_read_only');
    $this->getJson('/api/v1/customers', bearer($this->token))->assertOk();   // reading still works
})->skip(fn () => ! function_exists('seedPlans'));

test('mass assignment: business, owner, ids and stock fields cannot be set by the client', function () {
    $r = $this->postJson('/api/v1/suppliers', ['name' => 'Supplier X', 'businessid' => $this->other->businessid, 'userid' => $this->otherOwner->id,
        'id' => 99999, 'type' => 'Customer', 'status' => 'Active'], bearer($this->token))->assertCreated();
    $s = Customer::find($r->json('data.id'));
    expect($s->businessid)->toBe($this->biz->businessid)->and($s->userid)->toBe($this->owner->id)->and($s->type)->toBe('Supplier')->and($s->id)->not->toBe(99999);

    $p = productFor($this->biz, ['qnty' => 5]);
    $this->putJson('/api/v1/products/'.$p->id, ['qnty' => 999, 'name' => 'Renamed'], bearer($this->token))->assertStatus(422)->assertJsonStructure(['errors' => ['qnty']]);
    $this->putJson('/api/v1/products/'.$p->id, ['name' => 'Renamed', 'businessid' => $this->other->businessid, 'totalprice' => 1], bearer($this->token))->assertStatus(422);
    $this->putJson('/api/v1/products/'.$p->id, ['name' => 'Renamed', 'businessid' => $this->other->businessid], bearer($this->token))->assertOk();
    expect($p->fresh()->businessid)->toBe($this->biz->businessid)->and((float) $p->fresh()->qnty)->toBe(5.0)->and($p->fresh()->name)->toBe('Renamed');

    $this->putJson('/api/v1/customers/'.$s->id, ['type' => 'Customer', 'name' => 'Still supplier'], bearer($this->token))->assertOk();
    expect($s->fresh()->type)->toBe('Supplier');
});

test('internal errors never expose traces, only a reference', function () {
    Route::middleware(['api', 'auth:sanctum', 'api.context'])->get('api/v1/_test-boom', fn () => throw new \RuntimeException('SQLSTATE secret password=hunter2 at /var/www/app.php'));
    config(['app.debug' => true]);
    $r = $this->getJson('/api/v1/_test-boom', bearer($this->token))->assertStatus(500)->assertJsonPath('code', 'server_error');
    expect($r->getContent())->not->toContain('hunter2')->not->toContain('/var/www')->not->toContain('trace')
        ->and($r->json('reference'))->not->toBeEmpty();
});

test('rate limits answer 429 with Retry-After', function () {
    config(['api.rate_limits.api' => 3]);
    $this->withServerVariables(['REMOTE_ADDR' => '10.20.30.40']);   // a client that has not called the API yet
    foreach (range(1, 3) as $i) {
        $this->getJson('/api/v1/ping')->assertOk();
    }
    $this->getJson('/api/v1/ping')->assertStatus(429)->assertJsonPath('code', 'rate_limited')->assertHeader('Retry-After');
});

test('uploads are checked by type, size and content', function () {
    $e = Expense::create(['businessid' => $this->biz->businessid, 'userid' => $this->owner->id, 'category' => 1, 'orderno' => 'E1', 'itemid' => 1,
        'expensename' => 'Rent', 'qnty' => 1, 'unit' => '', 'amount' => 100, 'approval' => 'Accepted', 'status' => 'Closed', 'expdate' => now()]);
    $url = '/api/v1/expenses/'.$e->id.'/attachments';

    $this->post($url, ['file' => UploadedFile::fake()->createWithContent('shell.php', '<?php system($_GET["c"]);')], bearer($this->token))->assertStatus(422);
    $this->post($url, ['file' => UploadedFile::fake()->createWithContent('receipt.png', '<?php echo 1; ?>')], bearer($this->token))->assertStatus(422);
    $this->post($url, ['file' => UploadedFile::fake()->create('big.pdf', 9000, 'application/pdf')], bearer($this->token))->assertStatus(422);
    $this->post($url, ['file' => UploadedFile::fake()->image('receipt.jpg', 400, 300)], bearer($this->token))->assertCreated()->assertJsonPath('data.mime', 'image/jpeg');
});

test('sensitive operations are audited with the API channel', function () {
    $this->postJson('/api/v1/expenses', ['expensename' => 'Rent', 'amount' => 50, 'date' => now()->toDateString()], idem($this->token))->assertCreated();
    $this->postJson('/api/v1/auth/logout', [], bearer($this->token))->assertOk();
    expect(\App\Models\AuditLog::whereIn('event', ['api.token_issued', 'expense.created', 'api.logout'])->pluck('event')->unique()->sort()->values()->all())
        ->toBe(['api.logout', 'api.token_issued', 'expense.created']);
});
