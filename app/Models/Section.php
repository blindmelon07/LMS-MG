<?php

namespace App\Models;

use Database\Factories\SectionFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $school_year_id
 * @property int $grade_level_id
 * @property string $name
 * @property int|null $adviser_id
 * @property-read SchoolYear $schoolYear
 * @property-read GradeLevel $gradeLevel
 * @property-read User|null $adviser
 */
#[Fillable(['school_year_id', 'grade_level_id', 'name', 'adviser_id'])]
class Section extends Model
{
    /** @use HasFactory<SectionFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<SchoolYear, $this>
     */
    public function schoolYear(): BelongsTo
    {
        return $this->belongsTo(SchoolYear::class);
    }

    /**
     * @return BelongsTo<GradeLevel, $this>
     */
    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function adviser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'adviser_id');
    }

    /**
     * @return HasMany<Enrollment, $this>
     */
    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    /**
     * @return BelongsToMany<Learner, $this>
     */
    public function learners(): BelongsToMany
    {
        return $this->belongsToMany(Learner::class, 'enrollments')->withTimestamps();
    }

    /**
     * @return HasMany<TeachingAssignment, $this>
     */
    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class);
    }

    public function displayName(): string
    {
        return "{$this->gradeLevel->name} - {$this->name}";
    }

    /**
     * Limit the query to active school year sections the user may see:
     * all of them for school-wide users, otherwise the ones they handle.
     *
     * @param  Builder<Section>  $query
     */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->where('school_year_id', SchoolYear::active()?->id)
            ->unless($user->hasSchoolWideAccess(), fn (Builder $query) => $query->whereIn('id', $user->handledSectionIds()));
    }
}
