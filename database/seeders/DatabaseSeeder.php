<?php

namespace Database\Seeders;

use App\Models\Enrollment;
use App\Models\GradeLevel;
use App\Models\Guardian;
use App\Models\Learner;
use App\Models\LearningArea;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\TeachingAssignment;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * @var array<int, array{0: string, 1: string}>
     */
    private const array LEARNING_AREAS = [
        ['Filipino', 'FIL'],
        ['English', 'ENG'],
        ['Mathematics', 'MATH'],
        ['Science', 'SCI'],
        ['Araling Panlipunan', 'AP'],
        ['Values Education', 'VE'],
        ['MAPEH', 'MAPEH'],
        ['Technology and Livelihood Education', 'TLE'],
    ];

    /**
     * @var array<int, array<int, string>>
     */
    private const array SECTION_NAMES = [
        7 => ['Rizal', 'Bonifacio'],
        8 => ['Mabini', 'Luna'],
        9 => ['Silang', 'Jacinto'],
        10 => ['Del Pilar', 'Aguinaldo'],
    ];

    /**
     * Seed a demo La Medalla High School.
     *
     * Demo accounts all use the password "password".
     */
    public function run(): void
    {
        User::factory()->admin()->create([
            'name' => 'System Administrator',
            'username' => 'admin',
            'email' => 'admin@lamedalla.test',
        ]);

        User::factory()->schoolHead()->create([
            'name' => 'Rosario M. Bañares',
            'username' => 'schoolhead',
        ]);

        $teachers = User::factory()->teacher()->count(8)->sequence(
            ['name' => 'Juan Dela Cruz', 'username' => 'jdelacruz'],
            ['name' => 'Maria Santos', 'username' => 'msantos'],
            ['name' => 'Jose Reyes', 'username' => 'jreyes'],
            ['name' => 'Ana Bautista', 'username' => 'abautista'],
            ['name' => 'Pedro Garcia', 'username' => 'pgarcia'],
            ['name' => 'Liza Mendoza', 'username' => 'lmendoza'],
            ['name' => 'Ramon Villanueva', 'username' => 'rvillanueva'],
            ['name' => 'Grace Ramos', 'username' => 'gramos'],
        )->create();

        $schoolYear = SchoolYear::factory()->active()->create([
            'name' => '2026-2027',
            'starts_on' => '2026-06-15',
            'ends_on' => '2027-03-31',
        ]);

        $gradeLevels = collect(range(7, 12))->mapWithKeys(fn (int $level) => [
            $level => GradeLevel::factory()->create(['level' => $level, 'name' => "Grade {$level}"]),
        ]);

        $learningAreas = collect(self::LEARNING_AREAS)->map(
            fn (array $area) => LearningArea::factory()->create(['name' => $area[0], 'code' => $area[1]]),
        );

        $adviserIndex = 0;

        foreach (self::SECTION_NAMES as $level => $names) {
            foreach ($names as $name) {
                $section = Section::factory()->create([
                    'school_year_id' => $schoolYear->id,
                    'grade_level_id' => $gradeLevels[$level]->id,
                    'name' => $name,
                    'adviser_id' => $teachers[$adviserIndex++ % $teachers->count()]->id,
                ]);

                $learningAreas->each(fn (LearningArea $area, int $index) => TeachingAssignment::factory()->create([
                    'user_id' => $teachers[$index % $teachers->count()]->id,
                    'section_id' => $section->id,
                    'learning_area_id' => $area->id,
                ]));

                $this->seedLearners($section, 25);
            }
        }

        $this->call(AssessmentSeeder::class);
    }

    private function seedLearners(Section $section, int $count): void
    {
        Learner::factory()->count($count)->create()->each(function (Learner $learner) use ($section) {
            Enrollment::factory()->create([
                'learner_id' => $learner->id,
                'section_id' => $section->id,
                'school_year_id' => $section->school_year_id,
            ]);

            $guardian = Guardian::factory()->create([
                'name' => fake()->firstName().' '.$learner->last_name,
                'sms_consent' => fake()->boolean(90),
            ]);

            $learner->guardians()->attach($guardian->id, ['is_primary' => true]);
        });
    }
}
