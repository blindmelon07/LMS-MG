<?php

namespace Database\Seeders;

use App\Actions\Assessments\RecordAssessmentScores;
use App\Enums\AssessmentStatus;
use App\Enums\AssessmentType;
use App\Models\Assessment;
use App\Models\Competency;
use App\Models\GradeLevel;
use App\Models\LearningArea;
use App\Models\Section;
use App\Models\TeachingAssignment;
use Illuminate\Database\Seeder;

/**
 * Seeds sample Quarter 1 competencies and published summative tests with item-level results.
 */
class AssessmentSeeder extends Seeder
{
    /**
     * @var array<string, array<int, array{0: string, 1: string}>>
     */
    private const array COMPETENCIES = [
        'MATH' => [
            ['NS-Ia-1', 'Illustrates well-defined sets, subsets, universal sets, and the null set.'],
            ['NS-Ib-2', 'Solves problems involving sets with the use of Venn diagrams.'],
            ['NS-Ic-3', 'Represents the absolute value of a number on a number line.'],
            ['NS-Id-4', 'Performs fundamental operations on integers.'],
        ],
        'SCI' => [
            ['MT-Ia-1', 'Describes the components of a scientific investigation.'],
            ['MT-Ib-2', 'Distinguishes mixtures from substances based on a set of properties.'],
            ['MT-Ic-3', 'Recognizes that substances are classified into elements and compounds.'],
            ['MT-Id-4', 'Investigates properties of acidic and basic mixtures using natural indicators.'],
        ],
        'ENG' => [
            ['RC-Ia-1', 'Uses information from news reports, speeches, and informative talks.'],
            ['VC-Ib-2', 'Determines the meaning of words and expressions using context clues.'],
            ['LT-Ic-3', 'Explains how a selection may be influenced by culture and history.'],
            ['WC-Id-4', 'Uses appropriate cohesive devices in various types of speech.'],
        ],
    ];

    public function run(RecordAssessmentScores $recordScores): void
    {
        $gradeLevels = GradeLevel::query()->whereIn('level', [7, 8, 9, 10])->get();

        foreach (self::COMPETENCIES as $areaCode => $competencies) {
            $learningArea = LearningArea::query()->where('code', $areaCode)->firstOrFail();

            foreach ($gradeLevels as $gradeLevel) {
                foreach ($competencies as [$code, $description]) {
                    Competency::factory()->create([
                        'learning_area_id' => $learningArea->id,
                        'grade_level_id' => $gradeLevel->id,
                        'quarter' => 1,
                        'code' => "{$areaCode}{$gradeLevel->level}{$code}",
                        'description' => $description,
                    ]);
                }
            }
        }

        $assignments = TeachingAssignment::query()
            ->with(['section', 'learningArea', 'teacher'])
            ->whereHas('learningArea', fn ($query) => $query->whereIn('code', array_keys(self::COMPETENCIES)))
            ->get();

        foreach ($assignments as $assignment) {
            $this->seedSummativeTest($assignment, $recordScores);
        }
    }

    private function seedSummativeTest(TeachingAssignment $assignment, RecordAssessmentScores $recordScores): void
    {
        /** @var Section $section */
        $section = $assignment->section;

        $assessment = Assessment::factory()->withItemResponses()->create([
            'user_id' => $assignment->user_id,
            'section_id' => $section->id,
            'learning_area_id' => $assignment->learning_area_id,
            'quarter' => 1,
            'type' => AssessmentType::Summative,
            'title' => 'Summative Test No. 1',
            'scheduled_on' => '2026-07-24',
            'total_items' => 20,
            'status' => AssessmentStatus::Published,
        ]);

        $competencies = Competency::query()
            ->where('learning_area_id', $assignment->learning_area_id)
            ->where('grade_level_id', $section->grade_level_id)
            ->orderBy('code')
            ->pluck('id')
            ->values();

        foreach ($assessment->items as $item) {
            $item->update(['competency_id' => $competencies[intdiv($item->number - 1, 5)] ?? null]);
        }

        // Later competencies are harder, so analytics show realistic least-mastered competencies.
        $difficulty = [0.85, 0.7, 0.55, 0.4];

        $rows = $section->learners()->pluck('learners.id')->map(function (int $learnerId) use ($difficulty) {
            $ability = fake()->randomFloat(2, -0.25, 0.2);

            return [
                'learner_id' => $learnerId,
                'absent' => fake()->boolean(4),
                'correct_items' => array_values(array_filter(
                    range(1, 20),
                    fn (int $number) => fake()->randomFloat(2, 0, 1) < $difficulty[intdiv($number - 1, 5)] + $ability,
                )),
            ];
        })->all();

        $recordScores->handle($assessment, $rows, $assignment->teacher);
    }
}
