<?php

use App\Models\AuditLog;
use App\Models\Business;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

test('login screen can be rendered', function () {
    $this->get('/login')->assertOk();
});

test('users authenticate with phone and password', function () {
    [$user, $business] = ownerWithBusiness();

    $this->post('/login', ['phone' => $user->phone, 'password' => 'password'])
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
    expect(session('business.businessid'))->toBe($business->businessid);
    expect(AuditLog::where('event', 'auth.login')->where('user_id', $user->id)->exists())->toBeTrue();
});

test('invalid password is rejected and audited', function () {
    [$user] = ownerWithBusiness();

    $this->post('/login', ['phone' => $user->phone, 'password' => 'wrong'])->assertSessionHasErrors('phone');

    $this->assertGuest();
    expect(AuditLog::where('event', 'auth.login_failed')->count())->toBe(1);
});

test('login is throttled after repeated failures', function () {
    [$user] = ownerWithBusiness();

    foreach (range(1, 5) as $i) {
        $this->post('/login', ['phone' => $user->phone, 'password' => 'wrong']);
    }

    $this->post('/login', ['phone' => $user->phone, 'password' => 'password'])
        ->assertSessionHasErrors('phone');
    $this->assertGuest();
    expect(AuditLog::where('event', 'auth.lockout')->exists())->toBeTrue();
});

test('legacy md5 password hashes are accepted once and upgraded to bcrypt', function () {
    [$user] = ownerWithBusiness();
    $user->forceFill(['password' => md5('secret123')])->save();

    $this->post('/login', ['phone' => $user->phone, 'password' => 'secret123'])->assertRedirect();

    $this->assertAuthenticated();
    $hash = $user->fresh()->password;
    expect(password_get_info($hash)['algoName'])->toBe('bcrypt')
        ->and(Hash::check('secret123', $hash))->toBeTrue();
});

test('plain-text stored passwords are never accepted', function () {
    [$user] = ownerWithBusiness();
    $user->forceFill(['password' => 'plaintext'])->save();

    $this->post('/login', ['phone' => $user->phone, 'password' => 'plaintext'])->assertSessionHasErrors('phone');
    $this->assertGuest();
});

test('remember me works now that users has a remember_token column', function () {
    [$user] = ownerWithBusiness();

    $this->post('/login', ['phone' => $user->phone, 'password' => 'password', 'remember' => '1'])->assertRedirect();

    expect($user->fresh()->remember_token)->not->toBeNull();
});

test('login repairs an active-business pointer the user is not authorised for', function () {
    [$victim, $victimBiz] = ownerWithBusiness();
    [$attacker, $ownBiz] = ownerWithBusiness();
    // Simulate the pre-Phase-1 insecure switch having pointed the attacker at the victim.
    User::whereKey($attacker->id)->update(['businessid' => $victimBiz->businessid]);

    $this->post('/login', ['phone' => $attacker->phone, 'password' => 'password']);

    expect($attacker->fresh()->businessid)->toBe($ownBiz->businessid)
        ->and(session('business.businessid'))->toBe($ownBiz->businessid)
        ->and(AuditLog::where('event', 'tenancy.active_business_reset')->exists())->toBeTrue();
});

test('users can logout', function () {
    [$user] = ownerWithBusiness();

    $this->actingAs($user)->post('/logout')->assertRedirect('/');
    $this->assertGuest();
});

test('password hashes are never serialised', function () {
    [$user] = ownerWithBusiness();

    expect($user->toArray())->not->toHaveKey('password')->not->toHaveKey('remember_token');
});
