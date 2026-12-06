<?php

namespace App\Models;

use App\Enums\LearnerStatus;
use App\Enums\Sex;
use Database\Factories\LearnerFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $lrn
 * @property string $last_name
 * @property string $first_name
 * @property string|null $middle_name
 * @property string|null $extension_name
 * @property Sex $sex
 * @property Carbon|null $birthdate
 * @property string|null $address
 * @property LearnerStatus $status
 * @property-read string $full_name
 */
#[Fillable(['lrn', 'last_name', 'first_name', 'middle_name', 'extension_name', 'sex', 'birthdate', 'address', 'status'])]
class Learner extends Model
{
    /** @use HasFactory<LearnerFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $appends = ['full_name'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'sex' => Sex::class,
            'status' => LearnerStatus::class,
            'birthdate' => 'date',
        ];
    }

    /**
     * @return Attribute<non-falsy-string, never>
     */
    protected function fullName(): Attribute
    {
        return Attribute::get(function (): string {
            $middleInitial = $this->middle_name ? ' '.mb_substr($this->middle_name, 0, 1).'.' : '';
            $extension = $this->extension_name ? ' '.$this->extension_name : '';

            return "{$this->last_name}, {$this->first_name}{$extension}{$middleInitial}";
        });
    }

    /**
     * @return HasMany<Enrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * @return HasOne<Enrollment, $this>
     */
    public function currentEnrollment(): HasOne
    {
        return $this->hasOne(Enrollment::class)->ofMany(
            ['id' => 'max'],
            fn (Builder $query) => $query->whereHas('schoolYear', fn (Builder $schoolYear) => $schoolYear->where('is_active', true)),
        );
    }

    /**
     * @return BelongsToMany<Guardian, $this>
     */
    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class)->withPivot('is_primary')->withTimestamps();
    }

    /**
     * Limit the query to learners enrolled in any of the given sections.
     *
     * @param  Builder<Learner>  $query
     * @param  array<int, int>  $sectionIds
     */
    public function scopeInSections(Builder $query, array $sectionIds): void
    {
        $query->whereHas('enrollments', fn (Builder $enrollments) => $enrollments->whereIn('section_id', $sectionIds));
    }

    /**
     * @param  Builder<Learner>  $query
     */
    public function scopeSearch(Builder $query, ?string $term): void
    {
        if (blank($term)) {
            return;
        }

        $query->where(function (Builder $query) use ($term) {
            $query->where('lrn', 'like', "%{$term}%")
                ->orWhere('last_name', 'like', "%{$term}%")
                ->orWhere('first_name', 'like', "%{$term}%");
        });
    }
}
