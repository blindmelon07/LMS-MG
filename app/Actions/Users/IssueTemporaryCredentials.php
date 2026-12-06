<?php

namespace App\Actions\Users;

use App\Enums\SmsStatus;
use App\Enums\SmsType;
use App\Jobs\SendSmsMessage;
use App\Models\SmsMessage;
use App\Models\User;
use App\Support\Audit;
use App\Support\SmsTemplates;
use Illuminate\Support\Str;

/**
 * Generates a random, time-limited temporary password for the user and
 * sends it to their registered mobile number through the SMS gateway.
 */
class IssueTemporaryCredentials
{
    public function handle(User $user, ?User $issuedBy = null): SmsMessage
    {
        $temporaryPassword = $this->generatePassword();

        $user->forceFill([
            'password' => $temporaryPassword,
            'must_change_password' => true,
            'temporary_password_expires_at' => now()->addHours(config('sms.temporary_password_hours')),
        ])->save();

        $smsMessage = SmsMessage::query()->create([
            'type' => SmsType::Credential,
            'user_id' => $issuedBy?->id,
            'recipient_type' => $user->getMorphClass(),
            'recipient_id' => $user->id,
            'mobile_number' => $user->mobile_number,
            'content' => SmsTemplates::redactedTeacherCredentials($user->username),
            'status' => SmsStatus::Queued,
        ]);

        SendSmsMessage::dispatch(
            $smsMessage,
            SmsTemplates::teacherCredentials($user->username, $temporaryPassword),
        );

        Audit::record('user.credentials_issued', $user, "Temporary credentials sent to {$user->name}", user: $issuedBy);

        return $smsMessage;
    }

    /**
     * A 10-character password without visually ambiguous characters.
     */
    private function generatePassword(): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';

        return collect(range(1, 10))
            ->map(fn () => $alphabet[random_int(0, strlen($alphabet) - 1)])
            ->implode('');
    }

    /**
     * Build a unique username such as "jdelacruz" from a full name.
     */
    public static function usernameFor(string $name): string
    {
        $parts = preg_split('/\s+/', trim(Str::ascii($name))) ?: [$name];
        $first = $parts[0];
        $last = count($parts) > 1 ? end($parts) : '';

        $base = Str::lower(preg_replace('/[^A-Za-z]/', '', mb_substr($first, 0, 1).$last) ?? '');
        $base = $base !== '' ? $base : 'user';

        $username = $base;
        $suffix = 1;

        while (User::query()->where('username', $username)->exists()) {
            $username = $base.(++$suffix);
        }

        return $username;
    }
}
