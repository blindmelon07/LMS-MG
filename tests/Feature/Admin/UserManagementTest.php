<?php

use App\Enums\Role;
use App\Enums\SmsStatus;
use App\Enums\SmsType;
use App\Jobs\SendSmsMessage;
use App\Models\SmsMessage;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Queue;

test('non-administrators cannot access user management', function (Role $role) {
    $user = User::factory()->create(['role' => $role]);

    $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
})->with([Role::Teacher, Role::SchoolHead]);

test('guests are redirected to the login page', function () {
    $this->get(route('admin.users.index'))->assertRedirect(route('login'));
});

test('an administrator creates a teacher account and the temporary credentials are sent by sms', function () {
    Queue::fake([SendSmsMessage::class]);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'Maria Clara Santos',
            'mobile_number' => '+639171234567',
            'role' => Role::Teacher->value,
        ])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('admin.users.index'));

    $teacher = User::query()->where('name', 'Maria Clara Santos')->sole();

    expect($teacher->username)->toBe('msantos')
        ->and($teacher->role)->toBe(Role::Teacher)
        ->and($teacher->mobile_number)->toBe('09171234567')
        ->and($teacher->must_change_password)->toBeTrue()
        ->and($teacher->temporary_password_expires_at)->not->toBeNull();

    $smsMessage = SmsMessage::query()->sole();

    expect($smsMessage->type)->toBe(SmsType::Credential)
        ->and($smsMessage->mobile_number)->toBe('09171234567')
        ->and($smsMessage->content)->toContain('Username: msantos')
        ->and($smsMessage->content)->toContain('Temporary Password: [REDACTED]');

    Queue::assertPushed(SendSmsMessage::class, function (SendSmsMessage $job) use ($smsMessage, $teacher) {
        preg_match('/Temporary Password: (\S+)\./', (string) $job->contentOverride, $matches);

        return $job->smsMessage->is($smsMessage)
            && isset($matches[1])
            && Hash::check($matches[1], $teacher->password);
    });
});

test('generated usernames are unique', function () {
    Queue::fake([SendSmsMessage::class]);
    $admin = User::factory()->admin()->create();
    User::factory()->create(['username' => 'jreyes']);

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Jose Reyes',
        'mobile_number' => '09181234567',
        'role' => Role::Teacher->value,
    ])->assertSessionHasNoErrors();

    expect(User::query()->where('name', 'Jose Reyes')->value('username'))->toBe('jreyes2');
});

test('account creation requires a valid philippine mobile number', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.users.store'), [
            'name' => 'Juan Dela Cruz',
            'mobile_number' => '12345',
            'role' => Role::Teacher->value,
        ])
        ->assertSessionHasErrors([
            'mobile_number' => 'The mobile number must be a valid Philippine mobile number (e.g. 09171234567).',
        ]);

    expect(User::query()->where('name', 'Juan Dela Cruz')->exists())->toBeFalse();
});

test('resending credentials replaces the password with a new temporary one', function () {
    Queue::fake([SendSmsMessage::class]);
    $admin = User::factory()->admin()->create();
    $teacher = User::factory()->create();

    $this->actingAs($admin)
        ->post(route('admin.users.resend-credentials', $teacher))
        ->assertSessionHasNoErrors();

    $teacher->refresh();

    expect($teacher->must_change_password)->toBeTrue()
        ->and(Hash::check('password', $teacher->password))->toBeFalse();

    Queue::assertPushed(SendSmsMessage::class, 1);
});

test('an administrator can deactivate another account', function () {
    $admin = User::factory()->admin()->create();
    $teacher = User::factory()->create();

    $this->actingAs($admin)->patch(route('admin.users.toggle-active', $teacher));

    expect($teacher->refresh()->is_active)->toBeFalse();
});

test('an administrator cannot deactivate their own account', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->patch(route('admin.users.toggle-active', $admin))
        ->assertForbidden();

    expect($admin->refresh()->is_active)->toBeTrue();
});

test('an administrator cannot remove their own administrator role', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->put(route('admin.users.update', $admin), [
            'name' => $admin->name,
            'mobile_number' => $admin->mobile_number,
            'role' => Role::Teacher->value,
        ])
        ->assertForbidden();

    expect($admin->refresh()->role)->toBe(Role::Admin);
});

test('the credential sms is recorded as sent once the gateway accepts it', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)->post(route('admin.users.store'), [
        'name' => 'Ana Bautista',
        'mobile_number' => '09171234567',
        'role' => Role::Teacher->value,
    ]);

    $smsMessage = SmsMessage::query()->sole();

    expect($smsMessage->status)->toBe(SmsStatus::Sent)
        ->and($smsMessage->gateway_reference)->not->toBeNull();
});
