<?php

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Support\Facades\Route;

test('users can log in with their username regardless of letter case', function () {
    $user = User::factory()->create(['username' => 'jdelacruz']);

    $this->post(route('login.store'), [
        'username' => 'JDelaCruz',
        'password' => 'password',
    ])->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticatedAs($user);
    expect(AuditLog::query()->where('action', 'auth.login')->where('user_id', $user->id)->exists())->toBeTrue();
});

test('deactivated accounts cannot log in', function () {
    $user = User::factory()->inactive()->create();

    $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
    ])->assertSessionHasErrors([
        'username' => 'This account has been deactivated. Please contact the system administrator.',
    ]);

    $this->assertGuest();
});

test('an expired temporary password cannot be used to log in', function () {
    $user = User::factory()->withTemporaryPassword()->create();

    $this->travel(73)->hours();

    $this->post(route('login.store'), [
        'username' => $user->username,
        'password' => 'password',
    ])->assertSessionHasErrors([
        'username' => 'Your temporary password has expired. Please ask the system administrator to resend your credentials.',
    ]);

    $this->assertGuest();
});

test('a user deactivated during their session is logged out on the next request', function () {
    $user = User::factory()->create();

    $this->actingAs($user);
    $user->update(['is_active' => false]);

    $this->get(route('dashboard'))->assertRedirect(route('login'));

    $this->assertGuest();
});

test('public registration is disabled', function () {
    expect(Route::has('register'))->toBeFalse();
});
