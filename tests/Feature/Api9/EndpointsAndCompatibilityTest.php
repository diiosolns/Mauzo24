<?php

/*
 * Phase 9 — every read endpoint answers for an owner (with real data, in English and Swahili),
 * and the original /api/v1 endpoints keep their responses for existing clients.
 */

use App\Models\BankInfo;
use App\Models\WakalaInfo;

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness();
    $this->token = apiToken($this->owner);
    $this->product = productFor($this->biz, ['name' => 'Unga', 'selling_price' => 2000]);
    $this->customer = customerFor($this->biz);
    $this->supplier = customerFor($this->biz, 'Supplier');
    $this->account = BankInfo::create(['businessid' => $this->biz->businessid, 'userid' => $this->owner->id, 'bank' => 'Till', 'accno' => 'C1', 'accname' => 'Till', 'balance' => 1000, 'acctype' => 'Cash', 'status' => 'Active', 'kind' => 'cash']);
    WakalaInfo::create(['businessid' => $this->biz->businessid, 'userid' => $this->owner->id, 'operator' => 'M-Pesa', 'agentno' => '1', 'agentname' => 'A', 'capital' => 1000, 'balance' => 500, 'service' => 'M-Pesa', 'status' => 'Active']);
    $this->sale = $this->postJson('/api/v1/sales', ['items' => [['product_id' => $this->product->id, 'qty' => 1, 'unit_price' => 2000]], 'payments' => [['method' => 'cash', 'amount' => 2000]]], idem($this->token))
        ->assertCreated()->json('data.transid');
});

dataset('read endpoints', [
    'auth/me', 'businesses', 'business', 'me', 'analytics', 'dashboard', 'dashboard/kpis?period=this_month', 'users', 'roles', 'permissions',
    'customers', 'suppliers', 'products', 'categories', 'categories?kind=expense', 'categories?kind=income', 'inventory', 'inventory/valuation',
    'inventory/alerts', 'inventory/locations', 'stock-movements', 'sales', 'purchases', 'expenses', 'income', 'accounts', 'documents', 'invoices',
    'quotations', 'proforma-invoices', 'receipts', 'reports', 'reports/sales-summary', 'reports/profit-loss', 'notifications', 'subscription',
    'wakala/agents', 'wakala/transactions', 'production/runs', 'sync/status', 'auth/devices', 'auth/tokens',
]);

test('read endpoint answers with JSON for the owner', function (string $path) {
    foreach (['en', 'sw'] as $lang) {
        $r = $this->getJson('/api/v1/'.$path, bearer($this->token, ['Accept-Language' => $lang]));
        $r->assertOk();
        expect($r->headers->get('Content-Type'))->toContain('application/json');
        auth()->forgetGuards();
    }
})->with('read endpoints');

test('detail endpoints answer for existing records', function () {
    $h = bearer($this->token);
    $this->getJson('/api/v1/products/'.$this->product->id, $h)->assertOk()->assertJsonPath('data.name', 'Unga');
    $this->getJson('/api/v1/customers/'.$this->customer->id, $h)->assertOk()->assertJsonPath('data.type', 'Customer');
    $this->getJson('/api/v1/suppliers/'.$this->supplier->id, $h)->assertOk()->assertJsonPath('data.type', 'Supplier');
    $this->getJson('/api/v1/customers/'.$this->customer->id.'/statement', $h)->assertOk();
    $this->getJson('/api/v1/accounts/'.$this->account->id, $h)->assertOk();
    $this->getJson('/api/v1/sales/'.$this->sale, $h)->assertOk()->assertJsonPath('data.lines.0.name', 'Unga');
    $this->getJson('/api/v1/users/'.$this->owner->id, $h)->assertOk()->assertJsonPath('data.access_source', 'owner');
    $this->getJson('/api/v1/production/recipes?product_id='.$this->product->id, $h)->assertOk();
    $this->getJson('/api/v1/reports/nope', $h)->assertNotFound();
});

test('reports run as JSON with columns, totals and KPIs, and export through the queue', function () {
    $r = $this->getJson('/api/v1/reports/sales-by-product?period=this_month', bearer($this->token))->assertOk();
    expect($r->json('meta.columns.0'))->toHaveKeys(['key', 'label', 'type'])->and($r->json('data.0'))->not->toBeNull()->and($r->json('meta.totals'))->toBeArray();
    $e = $this->postJson('/api/v1/reports/sales-by-product/exports?period=this_month', ['format' => 'csv'], idem($this->token))->assertStatus(201)->json('data');
    expect($e['status'])->toBe('completed');
    $this->getJson('/api/v1/report-exports/'.$e['uuid'], bearer($this->token))->assertOk()->assertJsonPath('data.status', 'completed');
    $this->get('/api/v1/report-exports/'.$e['uuid'].'/download', bearer($this->token))->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
});

test('backward compatibility: the original /api/v1 endpoints keep their shapes, with a token or the web session', function () {
    foreach (['token', 'session'] as $mode) {
        $h = $mode === 'token' ? bearer($this->token) : ['Accept' => 'application/json'];
        if ($mode === 'session') {
            $this->actingAs($this->owner, 'web');
        }
        $this->getJson('/api/v1/me', $h)->assertOk()->assertJsonStructure(['user' => ['id', 'name', 'phone'], 'business' => ['businessid', 'name'], 'access_source', 'roles', 'permissions']);
        $this->getJson('/api/v1/analytics?sections=kpis', $h)->assertOk()->assertJsonStructure(['kpis']);
        $sales = $this->getJson('/api/v1/sales?period=today', $h)->assertOk()->assertJsonStructure(['current_page', 'data' => [['transid', 'transdate', 'amounttotal', 'amountpaid', 'payment', 'customerid']], 'per_page', 'total']);
        expect($sales->json('data.0.transid'))->toBe($this->sale);
        $this->getJson('/api/v1/products', $h)->assertOk()->assertJsonPath('per_page', 100)
            ->assertJsonStructure(['current_page', 'data' => [['id', 'barcode', 'name', 'type', 'cat', 'qnty', 'unitprice']], 'total']);
        $this->getJson('/api/v1/expenses', $h)->assertOk()->assertJsonPath('per_page', 50);
        $this->postJson('/api/v1/customers', ['name' => 'Compat '.$mode, 'type' => 'Customer'], $h)->assertCreated()
            ->assertJsonPath('name', 'Compat '.$mode)->assertJsonStructure(['id', 'name', 'type', 'phone', 'email', 'location']);
        auth()->forgetGuards();
    }
    // Route names of the original endpoints are unchanged.
    foreach (['api.me', 'api.analytics', 'api.sales.index', 'api.products.index', 'api.expenses.index', 'api.customers.store'] as $name) {
        expect(\Illuminate\Support\Facades\Route::has($name))->toBeTrue();
    }
});

test('browser session requests go through Sanctum\'s stateful (session + CSRF) middleware; tokens do not need CSRF', function () {
    // Laravel skips the CSRF check while running tests, so the wiring is asserted instead.
    $api = app('router')->getMiddlewareGroups()['api'];
    expect($api)->toContain(\Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful::class)->toContain('throttle:api')
        ->and(config('sanctum.guard'))->toBe(['web']);
});
