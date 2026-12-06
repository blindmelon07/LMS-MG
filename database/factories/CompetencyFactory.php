<?php

namespace Database\Factories;

use App\Models\Competency;
use App\Models\GradeLevel;
use App\Models\LearningArea;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Competency>
 */
class CompetencyFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'learning_area_id' => LearningArea::factory(),
            'grade_level_id' => GradeLevel::factory(),
            'quarter' => fake()->numberBetween(1, 4),
            'code' => strtoupper(fake()->unique()->bothify('??#-Q#-##')),
            'description' => fake()->sentence(8),
        ];
    }
}
