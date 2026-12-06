<?php

namespace App\Models;

use Database\Factories\AssessmentResultFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $assessment_id
 * @property int $learner_id
 * @property float $score
 * @property float $percentage
 * @property int|null $recorded_by
 * @property-read Assessment $assessment
 * @property-read Learner $learner
 */
#[Fillable(['assessment_id', 'learner_id', 'score', 'percentage', 'recorded_by'])]
class AssessmentResult extends Model
{
    /** @use HasFactory<AssessmentResultFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'score' => 'float',
            'percentage' => 'float',
        ];
    }

    /**
     * @return BelongsTo<Assessment, $this>
     */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    /**
     * @return BelongsTo<Learner, $this>
     */
    public function learner(): BelongsTo
    {
        return $this->belongsTo(Learner::class);
    }

    /**
     * @return HasMany<ItemResponse, $this>
     */
    public function itemResponses(): HasMany
    {
        return $this->hasMany(ItemResponse::class);
    }
}
