<?php

use App\Models\Business;
use App\Models\BusinessMembership;
use App\Models\User;

test('registration screen can be rendered', function () {
    $this->get('/register')->assertOk();
});

test('registration creates owner, business and membership atomically on an empty database', function () {
    // The legacy code read MAX(business.id) and crashed with an empty business table.
    expect(Business::count())->toBe(0);

    $this->post('/register', [
        'username' => 'Mama Shop',
        'phone' => '0712345678',
        'password' => 'password-123',
        'password_confirmation' => 'password-123',
    ])->assertRedirect(route('dashboard', absolute: false));

    $user = User::where('phone', '0712345678')->firstOrFail();
    $business = Business::where('userid', $user->id)->firstOrFail();

    $this->assertAuthenticatedAs($user);
    expect($business->businessid)->toBe('MB25'.str_pad((string) $business->id, 4, '0', STR_PAD_LEFT))
        ->and($user->businessid)->toBe($business->businessid)
        ->and($user->role)->toBe('Owner')
        ->and(BusinessMembership::where('user_id', $user->id)->where('businessid', $business->businessid)->value('role'))->toBe('Owner');
});

test('duplicate phone numbers are rejected with a validation error, not an SQL error', function () {
    User::factory()->create(['phone' => '0799999999', 'username' => '0799999999']);

    $this->post('/register', [
        'username' => 'Copy',
        'phone' => '0799999999',
        'password' => 'password-123',
        'password_confirmation' => 'password-123',
    ])->assertSessionHasErrors('phone');

    expect(User::where('phone', '0799999999')->count())->toBe(1);
});

test('the registration form asks for the business / brand name and keeps typed values after an error', function () {
    $this->get('/register')->assertOk()->assertSee('Business / brand name')->assertDontSee('Enter your username');
    $this->from('/register')->post('/register', ['username' => 'Duka la Asha', 'phone' => '0712345678', 'password' => 'x', 'password_confirmation' => 'y'])
        ->assertRedirect('/register')->assertSessionHasErrors('password');
    $this->get('/register')->assertSee('value="Duka la Asha"', false)->assertSee('value="0712345678"', false);
    $this->post('/register', ['username' => '', 'phone' => '0712345679', 'password' => 'secret-pass-1', 'password_confirmation' => 'secret-pass-1'])
        ->assertSessionHasErrors(['username' => 'The business / brand name field is required.']);
});

