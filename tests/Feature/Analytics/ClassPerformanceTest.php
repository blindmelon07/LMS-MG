<?php

use App\Enums\AssessmentStatus;
use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\LearningArea;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\TeachingAssignment;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $schoolYear = SchoolYear::factory()->active()->create();
    $this->rizal = Section::factory()->create(['school_year_id' => $schoolYear->id, 'name' => 'Rizal']);
    $this->luna = Section::factory()->create(['school_year_id' => $schoolYear->id, 'name' => 'Luna']);
    $this->math = LearningArea::factory()->create();
    $this->admin = User::factory()->admin()->create();
});

/**
 * Create an assessment with one result per given percentage.
 *
 * @param  array<int, float>  $percentages
 */
function assessmentWithPercentages(Section $section, LearningArea $area, array $percentages, AssessmentStatus $status = AssessmentStatus::Published, int $quarter = 1): Assessment
{
    $assessment = Assessment::factory()->create([
        'status' => $status,
        'section_id' => $section->id,
        'learning_area_id' => $area->id,
        'quarter' => $quarter,
    ]);

    foreach ($percentages as $percentage) {
        AssessmentResult::factory()->create(['assessment_id' => $assessment->id, 'percentage' => $percentage]);
    }

    return $assessment;
}

test('the MPS of each class averages the results of its published and closed assessments', function () {
    assessmentWithPercentages($this->rizal, $this->math, [80, 60]);
    assessmentWithPercentages($this->rizal, $this->math, [100], AssessmentStatus::Closed);
    assessmentWithPercentages($this->rizal, $this->math, [0], AssessmentStatus::Draft);
    assessmentWithPercentages($this->luna, $this->math, [50]);

    $this->actingAs($this->admin)
        ->get(route('analytics.class-performance'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('analytics/class-performance')
            ->where('sections.0.name', $this->rizal->displayName())
            ->where("sections.0.cells.{$this->math->id}", 80)
            ->where('sections.0.mps', 80)
            ->where('sections.1.mps', 50)
            ->where('overall.mps', 72.5)
            ->where('overall.mastery_level', 'Moving Towards Mastery')
        );
});

test('the quarter filter only counts assessments of that quarter', function () {
    assessmentWithPercentages($this->rizal, $this->math, [90], quarter: 1);
    assessmentWithPercentages($this->rizal, $this->math, [30], quarter: 2);

    $this->actingAs($this->admin)
        ->get(route('analytics.class-performance', ['quarter' => 2]))
        ->assertInertia(fn (Assert $page) => $page->where('sections.0.mps', 30));
});

test('a teacher only sees the sections they handle', function () {
    $teacher = TeachingAssignment::factory()->create(['section_id' => $this->rizal->id])->teacher;

    $this->actingAs($teacher)
        ->get(route('analytics.class-performance'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('sections', 1)
            ->where('sections.0.id', $this->rizal->id)
        );

    $this->actingAs($teacher)
        ->get(route('analytics.class-performance', ['grade_level_id' => $this->luna->grade_level_id]))
        ->assertSessionHasErrors('grade_level_id');
});

test('the class performance report is exported as CSV', function () {
    assessmentWithPercentages($this->rizal, $this->math, [80]);

    $csv = $this->actingAs($this->admin)
        ->get(route('analytics.class-performance.export'))
        ->assertOk()
        ->streamedContent();

    expect($csv)->toContain("\"{$this->math->name} MPS\"")
        ->toContain("\"{$this->rizal->displayName()}\",80,80,\"Moving Towards Mastery\"");
});
