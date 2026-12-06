<?php

namespace Database\Factories;

use App\Models\GradeLevel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradeLevel>
 */
class GradeLevelFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'level' => fn () => max(6, (int) GradeLevel::query()->max('level')) + 1,
            'name' => fn (array $attributes) => "Grade {$attributes['level']}",
        ];
    }
}
