<?php

namespace Database\Factories;

use App\Models\LearningArea;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LearningArea>
 */
class LearningAreaFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->bothify('Subject ??##'),
            'code' => null,
        ];
    }
}
