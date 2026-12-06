<?php

namespace Database\Factories;

use App\Enums\LearnerStatus;
use App\Enums\Sex;
use App\Models\Learner;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Learner>
 */
class LearnerFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lrn' => fake()->unique()->numerify('############'),
            'last_name' => fake()->lastName(),
            'first_name' => fake()->firstName(),
            'middle_name' => fake()->optional()->lastName(),
            'extension_name' => null,
            'sex' => fake()->randomElement(Sex::cases()),
            'birthdate' => fake()->dateTimeBetween('-18 years', '-12 years')->format('Y-m-d'),
            'address' => fake()->optional()->address(),
            'status' => LearnerStatus::Active,
        ];
    }
}
