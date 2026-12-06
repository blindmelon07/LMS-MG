<?php

namespace App\Models;

use App\Enums\AssessmentStatus;
use App\Enums\AssessmentType;
use Database\Factories\AssessmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $user_id
 * @property int $section_id
 * @property int $learning_area_id
 * @property int $quarter
 * @property AssessmentType $type
 * @property string $title
 * @property string|null $description
 * @property Carbon|null $scheduled_on
 * @property int $total_items
 * @property bool $records_item_responses
 * @property AssessmentStatus $status
 * @property-read User $teacher
 * @property-read Section $section
 * @property-read LearningArea $learningArea
 * @property-read int|null $results_count
 * @property-read float|string|null $results_avg_percentage
 */
#[Fillable(['user_id', 'section_id', 'learning_area_id', 'quarter', 'type', 'title', 'description', 'scheduled_on', 'total_items', 'records_item_responses', 'status'])]
class Assessment extends Model
{
    /** @use HasFactory<AssessmentFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'type' => AssessmentType::class,
            'status' => AssessmentStatus::class,
            'scheduled_on' => 'date',
            'quarter' => 'integer',
            'total_items' => 'integer',
            'records_item_responses' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<Section, $this>
     */
    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    /**
     * @return BelongsTo<LearningArea, $this>
     */
    public function learningArea(): BelongsTo
    {
        return $this->belongsTo(LearningArea::class);
    }

    /**
     * @return HasMany<AssessmentItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(AssessmentItem::class)->orderBy('number');
    }

    /**
     * @return HasMany<AssessmentResult, $this>
     */
    public function results(): HasMany
    {
        return $this->hasMany(AssessmentResult::class);
    }

    /**
     * Limit the query to published or closed assessments, whose results count in reports.
     *
     * @param  Builder<Assessment>  $query
     */
    public function scopeReleased(Builder $query): void
    {
        $query->whereIn('status', [AssessmentStatus::Published, AssessmentStatus::Closed]);
    }

    public function isClosed(): bool
    {
        return $this->status === AssessmentStatus::Closed;
    }

    /**
     * Make sure there is exactly one item row per item number (1..total_items).
     */
    public function syncItemRows(): void
    {
        $this->items()->where('number', '>', $this->total_items)->delete();

        $existing = $this->items()->pluck('number')->all();
        $missing = array_diff(range(1, $this->total_items), $existing);

        $this->items()->createMany(array_map(fn (int $number) => ['number' => $number], $missing));
    }

    public function percentageFor(float $score): float
    {
        return $this->total_items > 0 ? round($score / $this->total_items * 100, 2) : 0.0;
    }
}
