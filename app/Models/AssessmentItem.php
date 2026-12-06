<?php

namespace App\Models;

use Database\Factories\AssessmentItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property int $assessment_id
 * @property int $number
 * @property int|null $competency_id
 * @property-read Assessment $assessment
 * @property-read Competency|null $competency
 */
#[Fillable(['assessment_id', 'number', 'competency_id'])]
class AssessmentItem extends Model
{
    /** @use HasFactory<AssessmentItemFactory> */
    use HasFactory;

    /**
     * @return BelongsTo<Assessment, $this>
     */
    public function assessment(): BelongsTo
    {
        return $this->belongsTo(Assessment::class);
    }

    /**
     * @return BelongsTo<Competency, $this>
     */
    public function competency(): BelongsTo
    {
        return $this->belongsTo(Competency::class);
    }

    /**
     * @return HasMany<ItemResponse, $this>
     */
    public function responses(): HasMany
    {
        return $this->hasMany(ItemResponse::class);
    }
}
