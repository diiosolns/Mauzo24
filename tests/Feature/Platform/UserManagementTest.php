<?php

use App\Models\AuditLog;
use App\Models\Platform\AccessResetToken;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

beforeEach(fn () => $this->admin = platformUser('admin'));

test('users can be searched and filtered', function () {
    User::factory()->create(['name' => 'Zawadi Mrema', 'phone' => '0788999000']);
    User::factory()->create(['name' => 'Other Person', 'status' => 'Suspended']);

    $this->actingAs($this->admin)->get(route('platform.users.index', ['q' => 'Zawadi']))->assertSee('Zawadi Mrema')->assertDontSee('Other Person');
    $this->actingAs($this->admin)->get(route('platform.users.index', ['status' => 'Suspended']))->assertSee('Other Person')->assertDontSee('Zawadi Mrema');
    $this->actingAs($this->admin)->get(route('platform.users.index', ['platform_role' => 'admin']))->assertSee($this->admin->name);
});

test('suspending a user ends their session and blocks login; reactivation restores it', function () {
    [$owner] = ownerWithBusiness();

    $this->actingAs($this->admin)->post(route('platform.users.suspend', $owner), ['reason' => 'Fraud investigation'])->assertSessionHas('success');
    expect($owner->fresh()->status)->toBe('Suspended');

    // Existing session is terminated on the next request
    $this->actingAs($owner->fresh())->get(route('sales.index'))->assertRedirect(route('login'));
    $this->assertGuest();

    // New sign-in refused
    $this->post('/login', ['phone' => $owner->phone, 'password' => 'password'])->assertSessionHasErrors('phone');
    $this->assertGuest();

    $this->actingAs($this->admin)->post(route('platform.users.reactivate', $owner));
    $this->post('/logout');
    $this->post('/login', ['phone' => $owner->phone, 'password' => 'password'])->assertRedirect();
    $this->assertAuthenticated();
});

test('admins cannot suspend themselves or a platform owner', function () {
    $owner = platformUser('super_admin');

    $this->actingAs($this->admin)->post(route('platform.users.suspend', $this->admin), ['reason' => 'x'])->assertSessionHas('error');
    $this->actingAs($this->admin)->post(route('platform.users.suspend', $owner), ['reason' => 'x'])->assertSessionHas('error');
    expect($owner->fresh()->status)->toBe('Active');
});

test('access reset issues a single-use, hashed, expiring link', function () {
    [$owner] = ownerWithBusiness();

    $response = $this->actingAs($this->admin)->post(route('platform.users.reset-access', $owner));
    $link = session('reset_link');
    $token = basename($link);
    $response->assertSessionHas('reset_link');

    // Only the hash is stored
    expect(AccessResetToken::where('token_hash', $token)->exists())->toBeFalse()
        ->and(AccessResetToken::where('token_hash', hash('sha256', $token))->exists())->toBeTrue();

    $this->post('/logout');
    // Wrong phone is rejected
    $this->post(route('access-reset.store', $token), ['phone' => '0000', 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass'])->assertSessionHasErrors('phone');
    // Correct phone sets the password
    $this->get(route('access-reset.show', $token))->assertOk()->assertSee($owner->name);
    $this->post(route('access-reset.store', $token), ['phone' => $owner->phone, 'password' => 'brand-new-pass', 'password_confirmation' => 'brand-new-pass'])->assertRedirect(route('login'));
    expect(Hash::check('brand-new-pass', $owner->fresh()->password))->toBeTrue();

    // Single use
    $this->get(route('access-reset.show', $token))->assertSee('invalid, has already been used');
    $this->post(route('access-reset.store', $token), ['phone' => $owner->phone, 'password' => 'another-pass-1', 'password_confirmation' => 'another-pass-1']);
    expect(Hash::check('brand-new-pass', $owner->fresh()->password))->toBeTrue();
});

test('expired reset links do not work and new links invalidate old ones', function () {
    [$owner] = ownerWithBusiness();
    $first = basename(app(\App\Services\Platform\UserAdministration::class)->issueAccessReset($owner, $this->admin));
    $second = basename(app(\App\Services\Platform\UserAdministration::class)->issueAccessReset($owner, $this->admin));

    $this->get(route('access-reset.show', $first))->assertSee('invalid');
    AccessResetToken::where('token_hash', hash('sha256', $second))->update(['expires_at' => now()->subMinute()]);
    $this->get(route('access-reset.show', $second))->assertSee('invalid');
});

test('support may reset access but not suspend users', function () {
    [$owner] = ownerWithBusiness();
    $support = platformUser('support');

    $this->actingAs($support)->post(route('platform.users.reset-access', $owner))->assertSessionHas('reset_link');
    $this->actingAs($support)->post(route('platform.users.suspend', $owner), ['reason' => 'x'])->assertForbidden();
});

test('user profile shows memberships and login activity', function () {
    [$owner, $biz] = ownerWithBusiness(bizAttrs: ['name' => 'Tanga Traders']);
    $this->post('/login', ['phone' => $owner->phone, 'password' => 'wrong']);
    $this->post('/login', ['phone' => $owner->phone, 'password' => 'password']);
    $this->post('/logout');

    expect($owner->fresh()->last_login_at)->not->toBeNull();
    $this->actingAs($this->admin)->get(route('platform.users.show', $owner))
        ->assertOk()->assertSee('Tanga Traders')->assertSee('login_failed')->assertSee('Login activity');
});

test('repeated failed logins raise a suspicious-activity notification', function () {
    [$owner] = ownerWithBusiness();
    foreach (range(1, 6) as $i) {
        $this->post('/login', ['phone' => $owner->phone, 'password' => 'nope']);
    }

    expect($owner->notifications()->where('data', 'like', '%suspicious_activity%')->exists())->toBeTrue()
        ->and($this->admin->notifications()->where('data', 'like', '%suspicious_activity%')->exists())->toBeTrue()
        ->and(AuditLog::where('event', 'security.suspicious_activity')->exists())->toBeTrue();
});
