<?php

use Illuminate\Support\Facades\File;

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness();
});

test('no view depends on Vite assets (no build exists on the server, and tests run withoutVite)', function () {
    $offenders = collect(File::allFiles(resource_path('views')))
        ->filter(fn ($f) => str_contains($f->getContents(), '@vite'))
        ->map(fn ($f) => $f->getRelativePathname())->values()->all();

    expect($offenders)->toBe([]);
});

test('every layout loads the system-wide theme and offers the switcher', function () {
    $pages = [
        [$this->owner, route('dashboard')],      // business layout (Phase 2–4 pages)
        [$this->owner, route('sales.index')],    // legacy backend layout
        [$this->owner, route('profile.edit')],
        [platformUser('super_admin'), route('platform.dashboard')],
    ];
    foreach ($pages as [$user, $url]) {
        $this->actingAs($user)->get($url)->assertOk()
            ->assertSee('mauzo-theme.css', false)
            ->assertSee('data-m24-theme-toggle', false)
            ->assertSee('m24:themechange', false);
    }
    auth()->logout();
    $this->get(route('login'))->assertOk()->assertSee('mauzo-theme.css', false)->assertSee('data-m24-theme-toggle', false);
    $this->get(route('password.request'))->assertOk()->assertSee('mauzo-theme.css', false);
});

test('layouts keep the content block right after the fixed header', function () {
    // The theme offsets content with `.nk-header-fixed + .nk-content`; an element in between
    // (the business layout used to put a <style> block there) made pages slide under the header.
    foreach (['layouts/business.blade.php', 'layouts/app.blade.php'] as $layout) {
        expect(file_get_contents(resource_path('views/'.$layout)))
            ->toMatch("/@include\\('backend\\.layout\\.header'\\)\\s*<div class=\"nk-content\">/");
    }
    // And a sibling-agnostic rule keeps the offset even if something is inserted later.
    expect(file_get_contents(public_path('backend/assets/css/mauzo-theme.css')))->toContain('.nk-header-fixed ~ .nk-content { margin-top: 3.75rem; }');
    $this->actingAs($this->owner)->get(route('roles.index'))->assertOk();
});

test('the add links open the list page with its add form', function () {
    $this->actingAs($this->owner)->get(route('customer.add'))->assertRedirect(route('customer.index', ['add' => 1]));
    $this->actingAs($this->owner)->get(route('dropdown.add'))->assertRedirect(route('dropdown.index', ['add' => 1]));
    $this->actingAs($this->owner)->get(route('service.add'))->assertRedirect(route('service.index', ['add' => 1]));
    $this->actingAs($this->owner)->get(route('customer.index', ['add' => 1]))->assertOk()->assertSee('id="addModal"', false);
});

test('the profile page renders in the app layout for business users and platform staff', function () {
    $this->actingAs($this->owner)->get(route('profile.edit'))->assertOk()
        ->assertSee('Profile information')->assertSee('Change password')->assertSee('Appearance')
        ->assertSee('cannot be deleted here'); // owners cannot self-delete

    $staff = platformUser('support');
    $this->actingAs($staff)->get(route('profile.edit'))->assertOk()->assertSee('Platform admin', false)->assertSee('Delete my account');
});

test('the auth helper pages render with the app theme', function () {
    $this->get(route('password.request'))->assertOk()->assertSee('Forgot your password?')->assertSee('name="email"', false);
    $this->get(route('password.reset', ['token' => 'abc', 'email' => 'a@b.test']))->assertOk()->assertSee('Choose a new password')->assertSee('value="abc"', false);
    $this->actingAs($this->owner)->get(route('password.confirm'))->assertOk()->assertSee('Confirm your password');
});

test('the profile menu is short enough to keep "Log Out" visible, and header tools sit on the far right', function () {
    [$owner] = ownerWithBusiness();
    $html = $this->actingAs($owner)->get(route('dashboard'))->assertOk()->getContent();
    preg_match('/<div class="dropdown-menu[^"]*m24-profile-menu">(.*?)<\/form>/s', $html, $m);
    expect($m)->not->toBeEmpty();
    $menu = $m[1];
    // Owner: profile, businesses, employees, billing, preferences + log out. No duplicates of the sidebar or the bell.
    expect(substr_count($menu, '<li>'))->toBeLessThanOrEqual(7)
        ->and($menu)->toContain(route('profile.edit'))->toContain(route('employee.index'))->toContain(route('preferences.edit'))
        ->toContain('Log Out')
        ->not->toContain('Account Settings')->not->toContain(route('notifications.index'))
        ->and(substr_count($menu, route('business.index')))->toBe(1);
    expect($html)->toContain('<div class="nk-header-tools ms-auto">');

    $platform = platformUser('super_admin');
    $this->actingAs($platform)->get(route('platform.dashboard'))->assertOk()
        ->assertSee('<div class="nk-header-tools ms-auto">', false)->assertSee('m24-profile-menu', false);
    expect(file_get_contents(public_path('backend/assets/css/mauzo-theme.css')))->toContain('.m24-profile-menu { max-height');
});
