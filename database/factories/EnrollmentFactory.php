<?php

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\Learner;
use App\Models\Section;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enrollment>
 */
class EnrollmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'learner_id' => Learner::factory(),
            'section_id' => Section::factory(),
            'school_year_id' => fn (array $attributes) => Section::query()->whereKey($attributes['section_id'])->value('school_year_id'),
        ];
    }
}
