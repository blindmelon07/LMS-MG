<?php

namespace Database\Factories;

use App\Enums\SmsStatus;
use App\Enums\SmsType;
use App\Models\SmsMessage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SmsMessage>
 */
class SmsMessageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => SmsType::Announcement,
            'user_id' => null,
            'mobile_number' => '09'.fake()->numerify('#########'),
            'content' => fake()->sentence(),
            'status' => SmsStatus::Queued,
        ];
    }
}
