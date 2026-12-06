<?php

namespace Database\Factories;

use App\Models\AssessmentItem;
use App\Models\AssessmentResult;
use App\Models\ItemResponse;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItemResponse>
 */
class ItemResponseFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'assessment_result_id' => AssessmentResult::factory(),
            'assessment_item_id' => AssessmentItem::factory(),
            'is_correct' => fake()->boolean(),
        ];
    }
}
