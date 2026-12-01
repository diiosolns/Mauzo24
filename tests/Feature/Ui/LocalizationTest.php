<?php

/*
 * Phase 8 — Swahili (default) and English. Tests run with APP_LOCALE=en (phpunit.xml) so older
 * English assertions keep working; these tests switch to Swahili explicitly.
 */

use App\Models\UserPreference;
use App\Support\Prefs;
use Illuminate\Support\Facades\File;

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness();
});

/** Every literal __('…') key used by views and PHP code. */
function m24TranslationKeys(): array
{
    $keys = [];
    foreach (['app', 'resources/views', 'routes', 'config'] as $dir) {
        foreach (File::allFiles(base_path($dir)) as $file) {
            if (! str_ends_with($file->getFilename(), '.php')) {
                continue;
            }
            preg_match_all("/(?:__|trans_choice)\\(\\s*'((?:[^'\\\\]|\\\\.)*)'/", $file->getContents(), $m);
            foreach ($m[1] as $k) {
                $keys[] = str_replace(["\\'", '\\\\'], ["'", '\\'], $k);
            }
        }
    }

    return array_values(array_unique(array_filter($keys, fn ($k) => preg_match('/[A-Za-z]{2}/', $k) && ! preg_match('/^[a-z]+\.[a-z_.]+$/', $k))));
}

test('lang/sw.json is valid and keeps every placeholder of its English key', function () {
    $sw = json_decode(file_get_contents(lang_path('sw.json')), true, 512, JSON_THROW_ON_ERROR);
    expect(count($sw))->toBeGreaterThan(2500);
    $broken = [];
    foreach ($sw as $en => $tr) {
        preg_match_all('/:[a-z]\w*/', $en, $a);
        preg_match_all('/:[a-z]\w*/', $tr, $b);
        sort($a[0]);
        sort($b[0]);
        if ($a[0] !== $b[0]) {
            $broken[] = $en;
        }
    }
    expect($broken)->toBe([]);
});

test('every translatable string in the code has a Swahili entry (no hardcoded English left behind)', function () {
    $sw = json_decode(file_get_contents(lang_path('sw.json')), true);
    $missing = array_values(array_filter(m24TranslationKeys(), fn ($k) => ! array_key_exists($k, $sw)));
    expect($missing)->toBe([]);
});

test('every label list translated at runtime has a Swahili entry', function () {
    $sw = json_decode(file_get_contents(lang_path('sw.json')), true);
    $missing = [];
    foreach (['operations.payment_methods', 'operations.account_kinds', 'operations.stock_movement_types', 'operations.recurring_frequencies',
        'reports.exports.formats', 'reports.schedules.frequencies', 'reports.schedules.periods', 'preferences.themes', 'platform.payment_methods',
        'analytics.payment_methods', 'analytics.periods', 'analytics.transaction_types', 'analytics.payment_statuses'] as $key) {
        foreach ((array) config($key) as $v) {
            if (is_string($v) && ! isset($sw[$v])) {
                $missing[] = "$key: $v";
            }
        }
    }
    foreach (['documents.statuses', 'reports.groups', 'platform.features'] as $key) {
        foreach ((array) config($key) as $v) {
            if (is_array($v) && isset($v['label']) && ! isset($sw[$v['label']])) {
                $missing[] = "$key: {$v['label']}";
            }
        }
    }
    expect($missing)->toBe([]);
});

test('Swahili validation, auth and pagination files mirror the English ones', function () {
    $en = require base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en/validation.php');
    $sw = require lang_path('sw/validation.php');
    expect(array_diff(array_keys($en), array_keys($sw)))->toBe([]);
    foreach (['auth', 'passwords', 'pagination'] as $f) {
        $enF = require base_path("vendor/laravel/framework/src/Illuminate/Translation/lang/en/$f.php");
        expect(array_diff(array_keys($enF), array_keys(require lang_path("sw/$f.php"))))->toBe([]);
    }
});

test('Swahili is the default language for guests', function () {
    config(['preferences.default_locale' => 'sw']);
    $this->get(route('login'))->assertOk()
        ->assertSee('<html lang="sw"', false)
        ->assertSee('Ingia')
        ->assertSee('action="'.route('language.switch', 'en').'"', false);
});

test('guests switch language in the session (no account needed)', function () {
    config(['preferences.default_locale' => 'sw']);
    $this->post(route('language.switch', 'en'))->assertRedirect();
    expect(session('locale'))->toBe('en');
    $this->get(route('login'))->assertSee('<html lang="en"', false)->assertSee('Login to Account');

    $this->post(route('language.switch', 'sw'));
    $this->get(route('login'))->assertSee('<html lang="sw"', false)->assertSee('Ingia kwenye Akaunti');

    $this->post(route('language.switch', 'fr'))->assertNotFound();
});

test('a signed-in user\'s language is saved on the account and survives a new session', function () {
    $this->actingAs($this->owner)->post(route('language.switch', 'sw'))
        ->assertRedirect()->assertSessionHas('success', 'Lugha imebadilishwa kuwa Kiswahili.');
    expect(UserPreference::where('user_id', $this->owner->id)->value('locale'))->toBe('sw');

    // New session (no session locale): the saved preference still applies.
    $this->flushSession();
    $this->actingAs($this->owner)->get(route('dashboard'))->assertOk()
        ->assertSee('<html lang="sw"', false)->assertSee('Dashibodi')->assertSee('Toka');

    $this->actingAs($this->owner)->postJson(route('language.switch', 'en'))->assertOk()->assertJson(['locale' => 'en']);
    $this->actingAs($this->owner)->get(route('dashboard'))->assertSee('<html lang="en"', false)->assertSee('Log Out');
});

test('validation messages and field names are shown in Swahili', function () {
    Prefs::save($this->owner, ['locale' => 'sw']);
    $this->actingAs($this->owner)->from(route('preferences.edit'))
        ->put(route('preferences.update'), ['locale' => 'sw', 'theme' => 'dark', 'timezone' => 'Mars/Base', 'date_format' => 'dmy', 'number_format' => 'nope'])
        ->assertRedirect(route('preferences.edit'))
        ->assertSessionHasErrors(['timezone' => 'Sehemu ya kanda ya saa lazima iwe kanda halali ya saa.', 'number_format' => 'muundo wa namba iliyochaguliwa si sahihi.']);

    // The form keeps what was typed after the error.
    $this->actingAs($this->owner)->get(route('preferences.edit'))->assertOk()
        ->assertSee('id="theme_dark" value="dark" checked', false)
        ->assertSee('Mapendeleo');
});

test('service messages are translated (exceptions and flashes)', function () {
    app()->setLocale('sw');
    expect(__('Quantity for :v1 must be greater than zero.', ['v1' => 'Sukari']))->toBe('Idadi ya Sukari lazima iwe zaidi ya sifuri.')
        ->and(__('Preferences saved.'))->toBe('Mapendeleo yamehifadhiwa.')
        ->and(__('validation.required', ['attribute' => __('validation.attributes.phone')]))->toBe('Sehemu ya namba ya simu inahitajika.');
});

test('config label lists follow the language and never leak between requests', function () {
    Prefs::save($this->owner, ['locale' => 'sw']);
    $this->actingAs($this->owner)->get(route('preferences.edit'))->assertOk();
    expect(config('preferences.themes.dark'))->toBe('Giza');

    Prefs::save($this->owner, ['locale' => 'en']);
    $this->actingAs($this->owner)->get(route('preferences.edit'))->assertOk();
    expect(config('preferences.themes.dark'))->toBe('Dark');
});

test('error pages are translated', function () {
    Prefs::save($this->owner, ['locale' => 'sw']);
    $this->actingAs($this->owner)->get(route('documents.show', 999999))->assertNotFound()
        ->assertSee('<html lang="sw"', false)->assertSee('SAMAHANI! Ukurasa haupatikani!');
    $this->actingAs($this->owner)->getJson(route('customer.show', 999999))->assertNotFound()->assertJson(['message' => 'Mteja hapatikani']);
    $worker = employeeOf($this->biz, 'Worker', 0);
    Prefs::reset();
    Prefs::save($worker, ['locale' => 'sw']);
    $this->actingAs($worker)->get(route('roles.index'))->assertForbidden()->assertSee('Huna ruhusa ya kitendo hiki.');
});

test('business pages render in Swahili for every main module', function (string $route) {
    Prefs::save($this->owner, ['locale' => 'sw', 'theme' => 'dark']);
    $this->actingAs($this->owner)->get(route($route))->assertOk()
        ->assertSee('<html lang="sw"', false)
        ->assertSee('var pref = "dark"', false);
})->with(['dashboard', 'sales.index', 'purchases.index', 'product.index', 'expense.index', 'customer.index', 'banking.index',
    'ops.pos', 'documents.index', 'reports.index', 'ops.stock.index', 'roles.index', 'preferences.edit', 'notifications.index', 'billing.index']);

test('the platform console renders in Swahili', function () {
    $staff = platformUser('super_admin');
    Prefs::save($staff, ['locale' => 'sw']);
    $this->actingAs($staff)->get(route('platform.dashboard'))->assertOk()->assertSee('<html lang="sw"', false)->assertSee('Dashibodi ya jukwaa');
});

test('unknown URLs show the 404 page in the visitor\'s language', function () {
    config(['preferences.default_locale' => 'sw']);
    $this->get('/hakuna-ukurasa-huu')->assertNotFound()->assertSee('<html lang="sw"', false)->assertSee('SAMAHANI! Ukurasa haupatikani!');
    $this->post(route('language.switch', 'en'));
    $this->get('/no-such-page')->assertNotFound()->assertSee('<html lang="en"', false)->assertSee('OOPS! Page not found!');
});

test('report rows, chart labels and document names follow the screen language', function () {
    app()->setLocale('sw');
    expect(\App\Support\DocLabels::get('invoice'))->toBe(config('documents.labels.sw.invoice'))
        ->and(__('Total revenue'))->toBe('Jumla ya mapato');
    app()->setLocale('en');
    expect(\App\Support\DocLabels::get('invoice'))->toBe('Invoice');
});

test('every business report renders in Swahili (labels translated, lookups unaffected)', function () {
    Prefs::save($this->owner, ['locale' => 'sw']);
    foreach (app(\App\Reports\ReportRegistry::class)->all() as $report) {
        if (($report->scope ?? 'business') !== 'business') {
            continue;
        }
        $this->actingAs($this->owner)->get(route('reports.show', $report->key))->assertOk();
    }
    $this->actingAs($this->owner)->get(route('reports.show', 'profit-loss'))->assertSee('Jumla ya mapato')->assertSee('Faida ghafi');
});
