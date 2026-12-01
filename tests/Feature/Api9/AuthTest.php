<?php

/*
 * Phase 9 — authentication, token lifecycle, devices, password reset and business selection.
 */

use App\Models\Api\ApiDevice;
use App\Models\Api\PersonalAccessToken;
use App\Models\AuditLog;
use App\Models\Business;
use App\Models\BusinessMembership;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;

beforeEach(function () {
    [$this->owner, $this->biz] = ownerWithBusiness(['phone' => '0711222333', 'email' => 'owner@example.test']);
    $this->owner->forceFill(['password' => bcrypt('api-test-pass')])->save();
});

function login(array $over = [])
{
    return test()->postJson('/api/v1/auth/login', $over + ['phone' => '0711222333', 'password' => 'api-test-pass', 'device_id' => 'phone-A-123456', 'device_name' => 'Tecno', 'platform' => 'android', 'app_version' => '1.0.0']);
}

test('login returns a Bearer token bound to the device, with profile, permissions and businesses', function () {
    $r = login()->assertCreated()
        ->assertJsonPath('data.token_type', 'Bearer')
        ->assertJsonPath('data.business.businessid', $this->biz->businessid)
        ->assertJsonPath('data.device.device_id', 'phone-A-123456')
        ->assertJsonPath('data.user.phone', '0711222333')
        ->assertJsonMissingPath('data.user.password');
    expect($r->json('data.token'))->toContain('|')
        ->and($r->json('data.permissions'))->toContain('sales.create')
        ->and($r->json('data.businesses.0.role'))->toBe('Owner')
        ->and($r->json('data.expires_at'))->not->toBeNull();

    $token = PersonalAccessToken::first();
    expect($token->device->device_uid)->toBe('phone-A-123456')->and($token->businessid)->toBe($this->biz->businessid)
        ->and($token->expires_at->isFuture())->toBeTrue()
        ->and(AuditLog::where('event', 'auth.login')->where('user_id', $this->owner->id)->exists())->toBeTrue();
    auth()->forgetGuards();

    $this->getJson('/api/v1/auth/me', bearer($r->json('data.token')))->assertOk()->assertJsonPath('data.user.id', $this->owner->id);
});

test('wrong credentials, suspended accounts, validation and lockout', function () {
    login(['password' => 'nope'])->assertStatus(401)->assertJsonPath('code', 'invalid_credentials');
    login(['device_id' => null])->assertStatus(422)->assertJsonPath('code', 'validation_failed')->assertJsonStructure(['errors' => ['device_id']]);

    $this->owner->forceFill(['status' => 'Suspended'])->save();
    login()->assertForbidden()->assertJsonPath('code', 'account_suspended');
    $this->owner->forceFill(['status' => 'Active'])->save();

    config(['mauzo.login_max_attempts' => 3]);
    // The first wrong password above already counts: two more failures reach the limit.
    foreach (range(1, 2) as $i) {
        login(['password' => 'wrong'.$i])->assertStatus(401);
    }
    login()->assertStatus(429)->assertJsonPath('code', 'too_many_attempts')->assertHeader('Retry-After');
    expect(PersonalAccessToken::count())->toBe(0);
});

test('missing, invalid, expired and revoked tokens are refused with 401', function () {
    $this->getJson('/api/v1/auth/me')->assertStatus(401)->assertJsonPath('code', 'unauthenticated');
    $this->getJson('/api/v1/auth/me', bearer('1|not-a-real-token'))->assertStatus(401)->assertJsonPath('code', 'unauthenticated');

    $token = apiToken($this->owner);
    PersonalAccessToken::query()->update(['expires_at' => now()->subMinute()]);
    $this->getJson('/api/v1/auth/me', bearer($token))->assertStatus(401);

    $token = apiToken($this->owner, 'phone-B-123456');
    $this->postJson('/api/v1/auth/logout', [], bearer($token))->assertOk();
    auth()->forgetGuards();
    $this->getJson('/api/v1/auth/me', bearer($token))->assertStatus(401);
});

test('refresh rotates the token: the new one works, the old one is revoked', function () {
    $old = apiToken($this->owner);
    $new = $this->postJson('/api/v1/auth/token/refresh', [], bearer($old))->assertOk()->json('data.token');
    auth()->forgetGuards();
    expect($new)->not->toBe($old);
    $this->getJson('/api/v1/auth/me', bearer($old))->assertStatus(401);
    auth()->forgetGuards();
    $this->getJson('/api/v1/auth/me', bearer($new))->assertOk();
    expect(PersonalAccessToken::count())->toBe(1)->and(PersonalAccessToken::first()->device->device_uid)->toBe('test-device-0001');
});

test('one token per device; signing in again on the same device replaces it; a cap on tokens per user', function () {
    apiToken($this->owner, 'same-device-001');
    apiToken($this->owner, 'same-device-001');
    expect(PersonalAccessToken::count())->toBe(1)->and(ApiDevice::count())->toBe(1);

    config(['api.max_tokens_per_user' => 2]);
    apiToken($this->owner, 'other-device-01');
    apiToken($this->owner, 'other-device-02');
    expect(PersonalAccessToken::count())->toBe(2);
});

test('device management: list devices and tokens, sign out one device, device binding', function () {
    $a = apiToken($this->owner, 'device-AAAA-01');
    $b = apiToken($this->owner, 'device-BBBB-02');

    $devices = $this->getJson('/api/v1/auth/devices', bearer($a))->assertOk()->json('data');
    expect(collect($devices)->pluck('device_id')->sort()->values()->all())->toBe(['device-AAAA-01', 'device-BBBB-02'])
        ->and(collect($devices)->firstWhere('device_id', 'device-AAAA-01')['is_current'])->toBeTrue();
    expect($this->getJson('/api/v1/auth/tokens', bearer($a))->json('data'))->toHaveCount(2);
    auth()->forgetGuards();

    // A token used with another device id is refused (copied token).
    $this->getJson('/api/v1/auth/me', bearer($a, ['X-Device-Id' => 'device-BBBB-02']))->assertStatus(401)->assertJsonPath('code', 'device_mismatch');
    auth()->forgetGuards();

    $bId = ApiDevice::where('device_uid', 'device-BBBB-02')->value('id');
    $this->deleteJson('/api/v1/auth/devices/'.$bId, [], bearer($a))->assertOk()->assertJsonPath('revoked_tokens', 1);
    auth()->forgetGuards();
    $this->getJson('/api/v1/auth/me', bearer($b))->assertStatus(401);
    auth()->forgetGuards();

    // Another user's device cannot be revoked.
    [$other] = ownerWithBusiness();
    apiToken($other, 'device-OTHER-01');
    $otherDevice = ApiDevice::where('user_id', $other->id)->value('id');
    $this->deleteJson('/api/v1/auth/devices/'.$otherDevice, [], bearer($a))->assertNotFound();

    $this->postJson('/api/v1/auth/logout-all', [], bearer($a))->assertOk();
    auth()->forgetGuards();
    $this->getJson('/api/v1/auth/me', bearer($a))->assertStatus(401);
});

test('a suspended user is cut off on the next request and the token is deleted', function () {
    $token = apiToken($this->owner);
    $this->owner->forceFill(['status' => 'Suspended'])->save();
    $this->getJson('/api/v1/auth/me', bearer($token))->assertForbidden()->assertJsonPath('code', 'account_suspended');
    expect(PersonalAccessToken::count())->toBe(0);
});

test('password change revokes other devices; reset by e-mail token works and revokes everything', function () {
    $a = apiToken($this->owner, 'device-AAAA-01');
    apiToken($this->owner, 'device-BBBB-02');
    $this->putJson('/api/v1/auth/password', ['current_password' => 'wrong', 'password' => 'new-pass-123', 'password_confirmation' => 'new-pass-123'], bearer($a))
        ->assertStatus(422)->assertJsonStructure(['errors' => ['current_password']]);
    $this->putJson('/api/v1/auth/password', ['current_password' => 'api-test-pass', 'password' => 'new-pass-123', 'password_confirmation' => 'new-pass-123'], bearer($a))
        ->assertOk()->assertJsonPath('revoked_tokens', 1);
    expect(PersonalAccessToken::count())->toBe(1);
    auth()->forgetGuards();

    Notification::fake();
    $this->postJson('/api/v1/auth/password/forgot', ['email' => 'nobody@example.test'])->assertStatus(202);
    $this->postJson('/api/v1/auth/password/forgot', ['email' => 'owner@example.test'])->assertStatus(202);   // same answer: no account discovery
    $token = Password::createToken($this->owner->fresh());
    $this->postJson('/api/v1/auth/password/reset', ['email' => 'owner@example.test', 'token' => 'bad', 'password' => 'reset-pass-1', 'password_confirmation' => 'reset-pass-1'])
        ->assertStatus(422)->assertJsonPath('code', 'invalid_reset_token');
    $this->postJson('/api/v1/auth/password/reset', ['email' => 'owner@example.test', 'token' => $token, 'password' => 'reset-pass-1', 'password_confirmation' => 'reset-pass-1'])->assertOk();
    expect(PersonalAccessToken::count())->toBe(0);
    $this->postJson('/api/v1/auth/login', ['phone' => '0711222333', 'password' => 'reset-pass-1', 'device_id' => 'device-CCCC-03'])->assertCreated();
});

test('business memberships and per-token business selection (no client-supplied id is trusted)', function () {
    $second = Business::factory()->create(['userid' => $this->owner->id, 'name' => 'Duka B']);
    BusinessMembership::create(['businessid' => $second->businessid, 'user_id' => $this->owner->id, 'role' => 'Owner', 'source' => 'owner']);
    [, $foreign] = ownerWithBusiness();

    $token = apiToken($this->owner);
    expect(collect($this->getJson('/api/v1/businesses', bearer($token))->json('data'))->pluck('businessid')->sort()->values()->all())
        ->toBe(collect([$this->biz->businessid, $second->businessid])->sort()->values()->all());

    $this->postJson('/api/v1/auth/business', ['businessid' => $foreign->businessid], bearer($token))->assertForbidden()->assertJsonPath('code', 'business_forbidden');
    $this->postJson('/api/v1/auth/business', ['businessid' => $second->businessid], bearer($token))->assertOk()->assertJsonPath('data.business.businessid', $second->businessid);
    auth()->forgetGuards();

    // The token now works in business B; the user's web pointer is unchanged.
    $this->getJson('/api/v1/business', bearer($token))->assertOk()->assertJsonPath('data.businessid', $second->businessid)->assertHeader('X-Business-Id', $second->businessid);
    expect($this->owner->fresh()->businessid)->toBe($this->biz->businessid);
    auth()->forgetGuards();

    // X-Business-Id per request: allowed for own businesses, refused (and audited) for others.
    $this->getJson('/api/v1/business', bearer($token, ['X-Business-Id' => $this->biz->businessid]))->assertOk()->assertJsonPath('data.businessid', $this->biz->businessid);
    auth()->forgetGuards();
    $this->getJson('/api/v1/business', bearer($token, ['X-Business-Id' => $foreign->businessid]))->assertForbidden()->assertJsonPath('code', 'business_forbidden');
    expect(AuditLog::where('event', 'api.business_denied')->exists())->toBeTrue();

    // Losing the membership cuts access at once, even with the business saved on the token.
    auth()->forgetGuards();
    BusinessMembership::where('businessid', $second->businessid)->delete();
    Business::where('id', $second->id)->update(['userid' => 999999]);
    $this->getJson('/api/v1/business', bearer($token))->assertForbidden();
});

test('profile and preferences can be updated; Accept-Language picks the response language', function () {
    $token = apiToken($this->owner);
    $this->patchJson('/api/v1/auth/me', ['name' => 'Mama Duka', 'password' => 'ignored', 'role' => 'admin'], bearer($token))->assertOk()->assertJsonPath('data.user.name', 'Mama Duka');
    expect($this->owner->fresh()->role)->toBe('Owner');
    $this->putJson('/api/v1/auth/preferences', ['locale' => 'sw', 'theme' => 'dark', 'timezone' => 'Bad/Zone'], bearer($token))->assertStatus(422);
    $this->putJson('/api/v1/auth/preferences', ['locale' => 'sw', 'theme' => 'dark'], bearer($token))->assertOk()->assertJsonPath('data.theme', 'dark');
    auth()->forgetGuards();
    $this->postJson('/api/v1/auth/login', ['phone' => '0711222333', 'password' => 'x', 'device_id' => 'device-SW-0001'], ['Accept-Language' => 'sw'])
        ->assertStatus(401);
    $this->getJson('/api/v1/sales', bearer($token, ['Accept-Language' => 'en']))->assertOk()->assertHeader('Content-Language', 'en');
    auth()->forgetGuards();
    $this->postJson('/api/v1/expenses', [], bearer($token, ['Accept-Language' => 'sw', 'Idempotency-Key' => 'k-sw-123456']))->assertStatus(422)
        ->assertJsonPath('errors.expensename.0', 'Sehemu ya sababu ya gharama inahitajika.');
});

test('ping works without signing in', function () {
    $this->getJson('/api/v1/ping')->assertOk()->assertJsonPath('data.status', 'ok')->assertJsonPath('data.api_version', 'v1');
});

test('nightly pruning removes expired and idle tokens, expired idempotency records and old tombstones', function () {
    apiToken($this->owner, 'device-prune-01');
    apiToken($this->owner, 'device-prune-02');
    PersonalAccessToken::orderBy('id')->first()->forceFill(['expires_at' => now()->subDay()])->save();
    \Illuminate\Support\Facades\DB::table('api_idempotency_records')->insert(['user_id' => $this->owner->id, 'idem_key' => 'old-key-0001', 'method' => 'POST', 'path' => 'x',
        'request_hash' => str_repeat('a', 64), 'status' => 'completed', 'expires_at' => now()->subHour(), 'created_at' => now(), 'updated_at' => now()]);
    \App\Models\Api\SyncTombstone::create(['businessid' => $this->biz->businessid, 'entity' => 'products', 'record_id' => '1', 'deleted_at' => now()->subDays(200)]);

    $this->artisan('mauzo:api-prune')->expectsOutputToContain('Tokens: 1')->assertExitCode(0);
    expect(PersonalAccessToken::count())->toBe(1)
        ->and(\Illuminate\Support\Facades\DB::table('api_idempotency_records')->count())->toBe(0)
        ->and(\App\Models\Api\SyncTombstone::count())->toBe(0);
});
