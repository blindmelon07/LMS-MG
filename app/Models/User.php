<?php

namespace App\Models;

use App\Enums\Role;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string|null $username
 * @property string|null $email
 * @property string|null $mobile_number
 * @property Role $role
 * @property bool $is_active
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property bool $must_change_password
 * @property Carbon|null $temporary_password_expires_at
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'username', 'email', 'mobile_number', 'role', 'is_active', 'password', 'must_change_password', 'temporary_password_expires_at'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => Role::class,
            'is_active' => 'boolean',
            'must_change_password' => 'boolean',
            'temporary_password_expires_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isSchoolHead(): bool
    {
        return $this->role === Role::SchoolHead;
    }

    public function isTeacher(): bool
    {
        return $this->role === Role::Teacher;
    }

    /**
     * Whether the user may view school-wide records (all learners, reports).
     */
    public function hasSchoolWideAccess(): bool
    {
        return $this->isAdmin() || $this->isSchoolHead();
    }

    public function temporaryPasswordHasExpired(): bool
    {
        return $this->must_change_password
            && $this->temporary_password_expires_at !== null
            && $this->temporary_password_expires_at->isPast();
    }

    /**
     * @return HasMany<Section, $this>
     */
    public function advisorySections(): HasMany
    {
        return $this->hasMany(Section::class, 'adviser_id');
    }

    /**
     * @return HasMany<TeachingAssignment, $this>
     */
    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class);
    }

    /**
     * IDs of sections the user advises or teaches in the active school year.
     *
     * @return array<int, int>
     */
    public function handledSectionIds(): array
    {
        $activeSchoolYear = SchoolYear::active();

        if ($activeSchoolYear === null) {
            return [];
        }

        $advised = $this->advisorySections()
            ->where('school_year_id', $activeSchoolYear->id)
            ->pluck('id');

        $taught = $this->teachingAssignments()
            ->whereHas('section', fn ($query) => $query->where('school_year_id', $activeSchoolYear->id))
            ->pluck('section_id');

        return $advised->merge($taught)->unique()->values()->all();
    }

    public function isAdviserOf(Section $section): bool
    {
        return $section->adviser_id === $this->id;
    }

    /**
     * Whether the user is assigned to teach the learning area in the section.
     */
    public function teaches(int $sectionId, int $learningAreaId): bool
    {
        return $this->teachingAssignments()
            ->where('section_id', $sectionId)
            ->where('learning_area_id', $learningAreaId)
            ->exists();
    }
}
