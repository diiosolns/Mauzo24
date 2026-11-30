<?php

use App\Models\User;

test('profile page renders (delete form route was missing its id parameter)', function () {
    [$user] = ownerWithBusiness();

    $this->actingAs($user)->get('/profile')->assertOk();
});

test('profile information can be updated without touching non-existent columns', function () {
    [$user] = ownerWithBusiness();

    $this->actingAs($user)->patch('/profile', ['name' => 'New Name', 'email' => 'new@example.com'])
        ->assertSessionHasNoErrors()->assertRedirect('/profile');

    expect($user->fresh()->name)->toBe('New Name')->and($user->fresh()->email)->toBe('new@example.com');
});

test('a business owner cannot delete their account and orphan their businesses', function () {
    [$user] = ownerWithBusiness();

    $this->actingAs($user)->delete(route('profile.destroy', $user->id), ['password' => 'password'])
        ->assertSessionHasErrorsIn('userDeletion', 'password');

    expect(User::find($user->id))->not->toBeNull();
});

test('an employee can delete their own account with the correct password', function () {
    [, $business] = ownerWithBusiness();
    $worker = employeeOf($business);

    $this->actingAs($worker)->delete(route('profile.destroy', $worker->id), ['password' => 'password'])
        ->assertRedirect('/');

    expect(User::find($worker->id))->toBeNull();
});
