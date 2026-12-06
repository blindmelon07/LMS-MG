<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;

test('users with a temporary password are redirected to the password change page', function () {
    $user = User::factory()->withTemporaryPassword()->create();

    $this->actingAs($user)
        ->get(route('learners.index'))
        ->assertRedirect(route('password.change'));
});

test('the password change page is rendered for users with a temporary password', function () {
    $user = User::factory()->withTemporaryPassword()->create();

    $this->actingAs($user)
        ->get(route('password.change'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('auth/change-password'));
});

test('users without a temporary password are sent to the dashboard', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->get(route('password.change'))
        ->assertRedirect(route('dashboard'));
});

test('the temporary password can be replaced', function () {
    $user = User::factory()->withTemporaryPassword()->create();

    $this->actingAs($user)
        ->put(route('password.change.update'), [
            'current_password' => 'password',
            'password' => 'my-new-password',
            'password_confirmation' => 'my-new-password',
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard'));

    $user->refresh();

    expect($user->must_change_password)->toBeFalse()
        ->and($user->temporary_password_expires_at)->toBeNull()
        ->and(Hash::check('my-new-password', $user->password))->toBeTrue();

    $this->get(route('learners.index'))->assertOk();
});

test('the new password must differ from the temporary password', function () {
    $user = User::factory()->withTemporaryPassword()->create();

    $this->actingAs($user)
        ->put(route('password.change.update'), [
            'current_password' => 'password',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])
        ->assertSessionHasErrors([
            'password' => 'Your new password must be different from the temporary password.',
        ]);

    expect($user->refresh()->must_change_password)->toBeTrue();
});

test('the temporary password must be entered correctly', function () {
    $user = User::factory()->withTemporaryPassword()->create();

    $this->actingAs($user)
        ->put(route('password.change.update'), [
            'current_password' => 'wrong-password',
            'password' => 'my-new-password',
            'password_confirmation' => 'my-new-password',
        ])
        ->assertSessionHasErrors('current_password');

    expect($user->refresh()->must_change_password)->toBeTrue();
});
