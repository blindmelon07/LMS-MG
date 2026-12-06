<?php

namespace App\Actions\Users;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates an account for school personnel and sends temporary login
 * credentials to their registered mobile number.
 */
class CreateUserWithTemporaryCredentials
{
    public function __construct(private IssueTemporaryCredentials $issueTemporaryCredentials) {}

    /**
     * @param  array<string, mixed>  $attributes  Validated name, email, mobile_number and role
     */
    public function handle(array $attributes, User $createdBy): User
    {
        return DB::transaction(function () use ($attributes, $createdBy) {
            $user = User::query()->create([
                'name' => $attributes['name'],
                'username' => IssueTemporaryCredentials::usernameFor((string) $attributes['name']),
                'email' => $attributes['email'] ?? null,
                'mobile_number' => $attributes['mobile_number'],
                'role' => $attributes['role'],
                'is_active' => true,
                'password' => Str::random(40),
            ]);

            Audit::record('user.created', $user, "Created account for {$user->name} ({$user->role->label()})", user: $createdBy);

            $this->issueTemporaryCredentials->handle($user, $createdBy);

            return $user;
        });
    }
}
