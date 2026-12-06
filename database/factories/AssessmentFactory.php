<?php

namespace Database\Factories;

use App\Enums\AssessmentStatus;
use App\Enums\AssessmentType;
use App\Models\Assessment;
use App\Models\LearningArea;
use App\Models\Section;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Assessment>
 */
class AssessmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->teacher(),
            'section_id' => Section::factory(),
            'learning_area_id' => LearningArea::factory(),
            'quarter' => fake()->numberBetween(1, 4),
            'type' => AssessmentType::Summative,
            'title' => 'Summative Test '.fake()->numberBetween(1, 4),
            'description' => null,
            'scheduled_on' => fake()->dateTimeBetween('-2 months')->format('Y-m-d'),
            'total_items' => 20,
            'records_item_responses' => false,
            'status' => AssessmentStatus::Draft,
        ];
    }

    public function configure(): static
    {
        return $this->afterCreating(fn (Assessment $assessment) => $assessment->syncItemRows());
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => ['status' => AssessmentStatus::Published]);
    }

    public function closed(): static
    {
        return $this->state(fn (array $attributes) => ['status' => AssessmentStatus::Closed]);
    }

    public function withItemResponses(): static
    {
        return $this->state(fn (array $attributes) => ['records_item_responses' => true]);
    }
}
