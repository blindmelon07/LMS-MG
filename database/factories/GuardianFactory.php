<?php

namespace Database\Factories;

use App\Models\Guardian;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Guardian>
 */
class GuardianFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'relationship' => fake()->randomElement(['Mother', 'Father', 'Guardian', 'Grandparent']),
            'mobile_number' => '09'.fake()->numerify('#########'),
            'sms_consent' => true,
            'is_verified' => true,
        ];
    }
}
