<?php

namespace App\Models;

use Database\Factories\CompetencyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A learning competency (e.g. a MELC) that assessment items are tagged with.
 *
 * @property int $id
 * @property int $learning_area_id
 * @property int $grade_level_id
 * @property int $quarter
 * @property string $code
 * @property string $description
 * @property-read LearningArea $learningArea
 * @property-read GradeLevel $gradeLevel
 * @property-read int|null $learning_resources_count
 */
#[Fillable(['learning_area_id', 'grade_level_id', 'quarter', 'code', 'description'])]
class Competency extends Model
{
    /** @use HasFactory<CompetencyFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'quarter' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<LearningArea, $this>
     */
    public function learningArea(): BelongsTo
    {
        return $this->belongsTo(LearningArea::class);
    }

    /**
     * @return BelongsTo<GradeLevel, $this>
     */
    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class);
    }

    /**
     * @return HasMany<AssessmentItem, $this>
     */
    public function assessmentItems(): HasMany
    {
        return $this->hasMany(AssessmentItem::class);
    }

    /**
     * @return BelongsToMany<LearningResource, $this>
     */
    public function learningResources(): BelongsToMany
    {
        return $this->belongsToMany(LearningResource::class);
    }
}
