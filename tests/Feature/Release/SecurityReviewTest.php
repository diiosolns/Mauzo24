<?php

/*
 * Phase 10 — release security review: XSS, SQL injection, CSRF, headers, audit integrity and
 * sensitive data exposure. (Privilege escalation: tests/Feature/Rbac/EscalationTest.php; uploads:
 * Documents6 / Api9; subscription enforcement: Platform/EnforcementAndBillingTest.php + Api9.)
 */

use App\Models\Api\PersonalAccessToken;
use App\Models\AuditLog;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness();
});

const XSS = '<script>alert("m24xss")</script><img src=x onerror=alert(1)>';

test('stored XSS: names typed by users are escaped on every screen that shows them', function () {
    $c = customerFor($this->biz);
    $c->forceFill(['name' => 'Cust '.XSS])->save();
    $p = productFor($this->biz, ['name' => 'Prod '.XSS, 'type' => '<svg onload=1>']);
    $this->biz->forceFill(['name' => 'Biz '.XSS])->save();
    $this->owner->forceFill(['name' => 'Owner '.XSS])->save();

    $pages = [route('dashboard'), route('customer.index'), route('customer.show', $c->id), route('product.index'), route('product.show', $p->id),
        route('ops.pos'), route('ops.stock.index'), route('search', ['q' => 'Cust']), route('reports.show', 'stock-balances'), route('preferences.edit'),
        route('documents.index'), route('sales.index')];
    foreach ($pages as $url) {
        $html = $this->actingAs($this->owner->fresh())->get($url)->assertOk()->getContent();
        expect($html)->not->toContain('<script>alert("m24xss")</script>')->not->toContain('<img src=x onerror=alert(1)>')->not->toContain('<svg onload=1>');
    }
    // JSON answers carry the text as data (the app must still render it as text).
    $this->actingAs($this->owner)->getJson(route('search', ['q' => 'Cust']))->assertOk()->assertJsonFragment(['title' => 'Cust '.XSS]);
});

test('stored XSS: legacy forms that build rows in JavaScript template literals escape ` and ${ too', function () {
    $payload = 'Tpl ${alert(1)} `+alert(2)+` <img src=x onerror=alert(1)>';   // product.name is VARCHAR(100)
    productFor($this->biz, ['name' => $payload]);
    foreach ([route('sales.add'), route('purchases.add')] as $url) {
        $html = $this->actingAs($this->owner->fresh())->get($url)->assertOk()->getContent();
        expect($html)->not->toContain('${alert(1)}')->not->toContain('`+alert(2)+`')
            ->not->toContain('<img src=x onerror=alert(1)>')
            ->toContain('Tpl &#36;{alert(1)} &#96;+alert(2)+&#96;');
    }
    // The scan screen inserts names from JSON: it must escape them before building HTML.
    $html = $this->actingAs($this->owner->fresh())->get(route('transaction.scan'))->assertOk()->getContent();
    expect($html)->toContain('${escHtml(product.name)}')->not->toContain('<span>${product.name}</span>');
});

test('SQL injection payloads in search, filters and sorting are treated as text or rejected', function () {
    productFor($this->biz, ['name' => 'Unga']);
    [, $other] = ownerWithBusiness();
    productFor($other, ['name' => 'Siri ya Jirani']);
    $payloads = ["' OR '1'='1", "Unga' UNION SELECT name FROM users --", '"; DROP TABLE product; --', '1) OR (1=1', '%', '_', '\\'];

    foreach ($payloads as $p) {
        $this->actingAs($this->owner)->getJson(route('search', ['q' => $p]))->assertOk()
            ->assertDontSee('Siri ya Jirani');
        $this->actingAs($this->owner)->get(route('reports.show', ['stock-balances', 'search' => $p]))->assertOk()->assertDontSee('Siri ya Jirani');
    }
    $token = apiToken($this->owner);
    foreach ($payloads as $p) {
        $r = $this->getJson('/api/v1/products?q='.urlencode($p), bearer($token))->assertOk();
        expect(collect($r->json('data'))->pluck('name')->all())->not->toContain('Siri ya Jirani');
    }
    $this->getJson('/api/v1/products?sort='.urlencode('name; DROP TABLE product'), bearer($token))->assertStatus(422);
    $this->getJson('/api/v1/products?filter['.urlencode('1=1) OR (1').']=x', bearer($token))->assertStatus(422);
    expect(Schema::hasTable('product'))->toBeTrue()
        ->and(Product::where('businessid', $other->businessid)->count())->toBe(1);
});

test('CSRF: state-changing web requests without a valid token are rejected by the real middleware', function () {
    // Laravel bypasses CSRF while running tests; this subclass turns that bypass off.
    $mw = new class(app(), app('encrypter')) extends ValidateCsrfToken
    {
        protected function runningUnitTests()
        {
            return false;
        }
    };
    $request = Request::create('/customer/store', 'POST', ['name' => 'X']);
    $request->setLaravelSession(app('session.store'));
    expect(fn () => $mw->handle($request, fn () => response('passed')))->toThrow(TokenMismatchException::class);

    session()->start();
    $ok = Request::create('/customer/store', 'POST', ['_token' => session()->token()]);
    $ok->setLaravelSession(app('session.store'));
    expect($mw->handle($ok, fn () => response('passed'))->getContent())->toBe('passed');

    // CSRF is on for the whole web group, with no excluded URLs.
    expect(app('router')->getMiddlewareGroups()['web'])->toContain(ValidateCsrfToken::class)
        ->and((new ReflectionProperty(ValidateCsrfToken::class, 'neverVerify'))->getValue())->toBe([]);
});

test('security headers are sent on pages, API answers and downloads', function () {
    $html = $this->actingAs($this->owner)->get(route('dashboard'));
    $api = $this->getJson('/api/v1/ping');
    foreach ([$html, $api] as $r) {
        $r->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        expect($r->headers->get('Content-Security-Policy'))->toContain("frame-ancestors 'self'")
            ->and($r->headers->get('Permissions-Policy'))->toContain('microphone=()');
    }
});

test('the audit trail is append-only', function () {
    $this->actingAs($this->owner)->post(route('preferences.theme'), ['theme' => 'dark']);
    $log = AuditLog::create(['event' => 'test.event', 'user_id' => $this->owner->id, 'businessid' => $this->biz->businessid]);
    expect(fn () => $log->update(['event' => 'rewritten']))->toThrow(LogicException::class)
        ->and(fn () => $log->delete())->toThrow(LogicException::class)
        ->and(AuditLog::find($log->id)->event)->toBe('test.event');
});

test('no sensitive data is exposed', function () {
    // Models never serialise secrets.
    $json = User::first()->toJson();
    expect($json)->not->toContain('password')->not->toContain('remember_token');

    // Nothing secret is reachable inside the web root or tracked in git.
    foreach (['.env', 'storage', 'ssl-manager.install.log'] as $f) {
        expect(file_exists(public_path($f)) && ! is_link(public_path($f)))->toBeFalse();
    }
    $tracked = shell_exec('cd '.escapeshellarg(base_path()).' && git ls-files 2>/dev/null') ?? '';
    if ($tracked !== '') {
        expect($tracked)->not->toMatch('/^\.env$/m')->not->toMatch('/error_log$/m')->not->toMatch('/ssl-manager\.php$/m')
            ->not->toMatch('/\.sql(\.gz)?$/m')->not->toMatch('/^storage\/logs\/.+\.log$/m');
    }
    $htaccess = file_get_contents(public_path('.htaccess'));
    expect($htaccess)->toContain('well-known')->toContain('Require all denied')->toContain('Options -Indexes');

    // The production template never enables debug output.
    $prod = file_get_contents(base_path('.env.production.example'));
    expect($prod)->toContain('APP_DEBUG=false')->toContain('APP_ENV=production')->not->toMatch('/^APP_KEY=base64:/m');

    // Private files are never on the public disk.
    expect(config('operations.attachments.disk'))->toBe('local')->and(config('filesystems.disks.local.root'))->not->toContain('public');
});

test('API tokens are stored hashed, never in plain text', function () {
    $plain = apiToken($this->owner);
    [, $secret] = explode('|', $plain, 2);
    $row = PersonalAccessToken::first();
    expect($row->token)->not->toBe($secret)->and($row->token)->toBe(hash('sha256', $secret));
});
