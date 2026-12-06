<?php

namespace Database\Factories;

use App\Enums\ResourceType;
use App\Models\GradeLevel;
use App\Models\LearningArea;
use App\Models\LearningResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Http\UploadedFile;

/**
 * @extends Factory<LearningResource>
 */
class LearningResourceFactory extends Factory
{
    /**
     * A shared link to an external video lesson by default.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->teacher(),
            'learning_area_id' => LearningArea::factory(),
            'grade_level_id' => GradeLevel::factory(),
            'quarter' => fake()->numberBetween(1, 4),
            'type' => ResourceType::Video,
            'title' => rtrim(fake()->sentence(4), '.'),
            'description' => fake()->sentence(),
            'url' => fake()->url(),
        ];
    }

    /**
     * An uploaded PDF module stored on the private disk.
     */
    public function withFile(string $name = 'module.pdf'): static
    {
        return $this->state(function (array $attributes) use ($name) {
            $file = UploadedFile::fake()->create($name, 120, 'application/pdf');

            return [
                'type' => ResourceType::Module,
                'url' => null,
                'file_path' => $file->store(LearningResource::DIRECTORY, LearningResource::DISK),
                'file_name' => $name,
                'mime_type' => 'application/pdf',
                'file_size' => $file->getSize(),
            ];
        });
    }
}
