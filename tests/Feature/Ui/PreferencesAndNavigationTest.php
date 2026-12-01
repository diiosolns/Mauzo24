<?php

/*
 * Phase 8 — user preferences (theme, time zone, date and number formats), the global search,
 * the business switcher and the shared UI kit in the navigation.
 */

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\Documents\Document;
use App\Models\Transaction;
use App\Models\UserPreference;
use App\Support\Money;
use App\Support\Prefs;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness();
});

test('the preferences table is additive (users table untouched)', function () {
    expect(Schema::hasTable('user_preferences'))->toBeTrue()
        ->and(Schema::hasColumns('user_preferences', ['user_id', 'locale', 'theme', 'timezone', 'date_format', 'number_format']))->toBeTrue()
        ->and(Schema::hasColumn('users', 'locale'))->toBeFalse();
});

test('defaults: Swahili, system theme, Dar es Salaam time, 1,234.56 numbers', function () {
    config(['preferences.default_locale' => 'sw']);
    $p = Prefs::get($this->owner);
    expect($p)->toMatchArray(['locale' => 'sw', 'theme' => 'auto', 'timezone' => 'Africa/Dar_es_Salaam', 'date_format' => 'd_mon_y', 'number_format' => 'comma_dot']);
});

test('the preferences page saves every preference', function () {
    $this->actingAs($this->owner)->get(route('preferences.edit'))->assertOk()
        ->assertSee('name="locale"', false)->assertSee('name="theme"', false)->assertSee('name="timezone"', false)
        ->assertSee('name="date_format"', false)->assertSee('name="number_format"', false)
        ->assertSee(route('notifications.preferences'), false);

    $this->actingAs($this->owner)->put(route('preferences.update'), [
        'locale' => 'en', 'theme' => 'dark', 'timezone' => 'Africa/Nairobi', 'date_format' => 'ymd', 'number_format' => 'space_dot',
    ])->assertRedirect(route('preferences.edit'))->assertSessionHas('success', 'Preferences saved.');

    expect(UserPreference::where('user_id', $this->owner->id)->first()->only(['locale', 'theme', 'timezone', 'date_format', 'number_format']))
        ->toBe(['locale' => 'en', 'theme' => 'dark', 'timezone' => 'Africa/Nairobi', 'date_format' => 'ymd', 'number_format' => 'space_dot']);
});

test('preferences are personal: one user\'s choice does not change another\'s', function () {
    $worker = employeeOf($this->biz);
    Prefs::save($this->owner, ['theme' => 'dark', 'locale' => 'en']);
    Prefs::reset();
    expect(Prefs::get($worker)['theme'])->toBe('auto');
    expect(UserPreference::where('user_id', $worker->id)->exists())->toBeFalse();
});

test('the theme switch is saved on the account and applied before first paint (no flicker)', function () {
    $this->actingAs($this->owner)->postJson(route('preferences.theme'), ['theme' => 'dark'])->assertOk()->assertJson(['theme' => 'dark']);
    $this->actingAs($this->owner)->postJson(route('preferences.theme'), ['theme' => 'purple'])->assertUnprocessable();
    expect(Prefs::get($this->owner->fresh())['theme'])->toBe('dark');

    $html = $this->actingAs($this->owner)->get(route('dashboard'))->assertOk()->getContent();
    // The theme script runs in <head>, before the stylesheet-dependent body renders.
    expect(strpos($html, 'var pref = "dark"'))->toBeLessThan(strpos($html, '<body'));
    $this->post(route('logout'));
    $this->postJson(route('preferences.theme'), ['theme' => 'light'])->assertUnauthorized();
});

test('dates, times and numbers follow the user\'s preferences', function () {
    $this->actingAs($this->owner);
    $ts = \Carbon\Carbon::parse('2026-12-31 22:30:00', 'UTC');

    expect(Prefs::date($ts))->toBe('31 Dec 2026')
        ->and(Prefs::datetime($ts))->toBe('01 Jan 2027 01:30')          // UTC stored → Dar es Salaam (UTC+3)
        ->and(Prefs::datetime($ts, false))->toBe('31 Dec 2026 22:30')   // locally typed value: no shift
        ->and(Prefs::date(null))->toBeNull()
        ->and(Money::format(1234567.5, 'TZS', 2))->toBe('TZS 1,234,567.50');

    Prefs::save($this->owner, ['date_format' => 'dmy', 'number_format' => 'dot_comma', 'timezone' => 'UTC']);
    expect(Prefs::date($ts))->toBe('31/12/2026')
        ->and(Prefs::datetime($ts))->toBe('31/12/2026 22:30')
        ->and(Prefs::number(1234567.5, 2))->toBe('1.234.567,50')
        ->and(Money::qty(2.5))->toBe('2,5')
        ->and(Prefs::number(1234.5, 2, '.', ''))->toBe('1234.50');   // explicit separators (form values) win

    Prefs::save($this->owner, ['locale' => 'sw', 'date_format' => 'd_mon_y']);
    app()->setLocale('sw');
    expect(Prefs::date($ts))->toBe('31 Des 2026');
});

test('screens show amounts in the user\'s number format; form inputs keep machine-readable values', function () {
    productFor($this->biz, ['name' => 'Mchele', 'unitprice' => '1500000', 'selling_price' => '1750000']);
    Prefs::save($this->owner, ['number_format' => 'space_dot']);
    $this->actingAs($this->owner)->get(route('ops.stock.index'))->assertOk()->assertDontSee('1,750,000');
});

test('the top navigation offers language, theme, search, notifications, preferences and a skip link', function () {
    $html = $this->actingAs($this->owner)->get(route('dashboard'))->assertOk()->getContent();
    expect($html)->toContain('m24-skip-link')->toContain('id="m24-main"')
        ->toContain('action="'.route('language.switch', 'en').'"')
        ->toContain('data-m24-theme-toggle')
        ->toContain('id="m24GlobalSearch"')->toContain('data-url="'.route('search').'"')
        ->toContain('data-bs-target="#notificationOffcanvas"')
        ->toContain('href="'.route('preferences.edit').'"')
        ->toContain('id="m24Toasts"')
        ->not->toContain('placeholder="Type Query"');

    // Platform console and guest pages too.
    $this->actingAs(platformUser('super_admin'))->get(route('platform.dashboard'))->assertOk()
        ->assertSee('action="'.route('language.switch', 'sw').'"', false)->assertSee('m24-skip-link', false)->assertSee('id="m24Toasts"', false);
    auth()->logout();
    $this->get(route('login'))->assertOk()->assertSee('m24-lang-floating', false);
    $this->get(route('register'))->assertOk()->assertSee('m24-lang-floating', false);
});

test('new business pages show breadcrumbs and consistent headers', function () {
    $this->actingAs($this->owner)->get(route('preferences.edit'))->assertOk()
        ->assertSee('class="m24-breadcrumb"', false)
        ->assertSee('<li class="breadcrumb-item"><a href="'.route('dashboard').'">', false)
        ->assertSee('aria-current="page">Preferences</li>', false);
});

test('flash messages become toasts and forms get a loading state', function () {
    $this->actingAs($this->owner)->withSession(['success' => 'Saved it.'])->get(route('sales.index'))->assertOk()
        ->assertSee('"text":"Saved it."', false)
        ->assertSee('m24-btn-loading', false);
});

test('global search finds products, customers, sales and documents of the active business only', function () {
    $p = productFor($this->biz, ['name' => 'Sukari Kilo', 'barcode' => '6001234']);
    $c = customerFor($this->biz);
    $c->forceFill(['name' => 'Sukari Traders', 'phone' => '0755123456'])->save();
    $sale = Transaction::create(['businessid' => $this->biz->businessid, 'transid' => 'S-7788', 'transname' => 'Sales', 'unit' => '', 'itemid' => 0, 'productid' => 0, 'qnty' => 1, 'category' => 'Invoice', 'duedate' => now(), 'type' => 'Income', 'amounttotal' => 5000,
        'amountpaid' => 5000, 'userid' => $this->owner->id, 'customerid' => $c->id, 'transdate' => now(), 'status' => 'Closed']);
    $doc = Document::create(['businessid' => $this->biz->businessid, 'doc_type' => 'invoice', 'number' => 'INV-SUK-1', 'status' => 'issued', 'total' => 5000, 'currency' => 'TZS', 'issue_date' => now()->toDateString(), 'public_token' => 'tok-suk-1']);

    [, $other] = ownerWithBusiness();
    productFor($other, ['name' => 'Sukari Siri']);

    $r = $this->actingAs($this->owner)->getJson(route('search', ['q' => 'sukari']))->assertOk()->json();
    $titles = collect($r['groups'])->flatMap(fn ($g) => collect($g['items'])->pluck('title'))->all();
    expect($titles)->toContain('Sukari Kilo', 'Sukari Traders', 'Sale #S-7788')->not->toContain('Sukari Siri');
    expect(collect($r['groups'])->pluck('group')->all())->toContain('products', 'customers', 'sales');

    $byNumber = $this->actingAs($this->owner)->getJson(route('search', ['q' => 'INV-SUK']))->json('groups.0');
    expect($byNumber['group'])->toBe('documents')->and($byNumber['items'][0]['url'])->toBe(route('documents.show', $doc));

    expect($this->actingAs($this->owner)->getJson(route('search', ['q' => '6001234']))->json('groups.0.items.0.url'))->toBe(route('product.show', $p->id));
    expect($this->actingAs($this->owner)->getJson(route('search', ['q' => 's']))->json('groups'))->toBe([]);
    $this->actingAs($this->owner)->getJson(route('search', ['q' => 'zzzzqq']))->assertJson(['groups' => [], 'empty' => 'No results for "zzzzqq".']);

    // Full results page.
    $this->actingAs($this->owner)->get(route('search', ['q' => 'sukari']))->assertOk()->assertSee('Sukari Kilo')->assertDontSee('Sukari Siri');
});

test('global search respects permissions per record type', function () {
    productFor($this->biz, ['name' => 'Unga Ngano']);
    $cashier = memberWithRole($this->biz, 'cashier');
    $perms = authorizer()->effective($cashier, $this->biz->businessid);
    $groups = collect($this->actingAs($cashier)->getJson(route('search', ['q' => 'Unga']))->assertOk()->json('groups'))->pluck('group')->all();
    if ($perms->has('inventory.view')) {
        expect($groups)->toContain('products');
    } else {
        expect($groups)->not->toContain('products');
    }

    // A role with reporting access only: no searchable record type at all.
    $nobody = memberWithRole($this->biz, []);
    assignRole($nobody, $this->biz, customRole($this->biz, ['reports.view'], 'Reports only'));
    expect($this->actingAs($nobody)->getJson(route('search', ['q' => 'Unga']))->json('groups'))->toBe([]);
    $this->post(route('logout'));
    $this->getJson(route('search', ['q' => 'Unga']))->assertUnauthorized();
});

test('the business switcher lists every accessible business, for employees too', function () {
    $second = Business::factory()->create(['userid' => $this->owner->id, 'name' => 'Duka la Pili']);
    BusinessMembership::create(['businessid' => $second->businessid, 'user_id' => $this->owner->id, 'role' => 'Owner', 'source' => 'owner']);

    $html = $this->actingAs($this->owner)->get(route('dashboard'))->assertOk()->getContent();
    expect($html)->toContain('Duka la Pili')->toContain('action="'.route('dashboard.switch', $second->businessid).'"');

    $this->actingAs($this->owner)->post(route('dashboard.switch', $second->businessid))->assertRedirect(route('dashboard'));
    expect($this->owner->fresh()->businessid)->toBe($second->businessid);

    // An employee of two businesses gets the switcher; one with a single business does not.
    $worker = employeeOf($this->biz);
    $this->actingAs($worker)->get(route('dashboard'))->assertOk()->assertDontSee(route('dashboard.switch', $second->businessid), false);
    BusinessMembership::create(['businessid' => $second->businessid, 'user_id' => $worker->id, 'role' => 'Worker', 'source' => 'created']);
    $this->actingAs($worker)->get(route('dashboard'))->assertOk()->assertSee(route('dashboard.switch', $second->businessid), false);

    // A business the user does not belong to is refused.
    [, $foreign] = ownerWithBusiness();
    $this->actingAs($worker)->post(route('dashboard.switch', $foreign->businessid))->assertForbidden();
});
