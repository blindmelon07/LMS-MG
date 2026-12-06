<?php

namespace App\Models;

use Database\Factories\ItemResponseFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Whether a learner answered a specific assessment item correctly.
 *
 * @property int $id
 * @property int $assessment_result_id
 * @property int $assessment_item_id
 * @property bool $is_correct
 */
#[Fillable(['assessment_result_id', 'assessment_item_id', 'is_correct'])]
class ItemResponse extends Model
{
    /** @use HasFactory<ItemResponseFactory> */
    use HasFactory;

    public $timestamps = false;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_correct' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<AssessmentResult, $this>
     */
    public function result(): BelongsTo
    {
        return $this->belongsTo(AssessmentResult::class, 'assessment_result_id');
    }

    /**
     * @return BelongsTo<AssessmentItem, $this>
     */
    public function item(): BelongsTo
    {
        return $this->belongsTo(AssessmentItem::class, 'assessment_item_id');
    }
}
