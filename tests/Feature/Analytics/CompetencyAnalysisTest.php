<?php

use App\Enums\AssessmentStatus;
use App\Models\Assessment;
use App\Models\Competency;
use App\Models\GradeLevel;
use App\Models\LearningArea;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\TeachingAssignment;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $schoolYear = SchoolYear::factory()->active()->create();
    $this->grade = GradeLevel::factory()->create();
    $this->rizal = Section::factory()->create(['school_year_id' => $schoolYear->id, 'grade_level_id' => $this->grade->id]);
    $this->luna = Section::factory()->create(['school_year_id' => $schoolYear->id, 'grade_level_id' => $this->grade->id]);
    $this->science = LearningArea::factory()->create();
    $this->competency = Competency::factory()->create([
        'learning_area_id' => $this->science->id,
        'grade_level_id' => $this->grade->id,
        'code' => 'SCI-1',
    ]);
    $this->admin = User::factory()->admin()->create();
});

/**
 * Create a two-item science assessment whose items are tagged with the competency.
 */
function taggedAssessment(Section $section, LearningArea $area, Competency $competency, AssessmentStatus $status = AssessmentStatus::Published, bool $recordsItems = true): Assessment
{
    $assessment = Assessment::factory()->create([
        'status' => $status,
        'section_id' => $section->id,
        'learning_area_id' => $area->id,
        'total_items' => 2,
        'records_item_responses' => $recordsItems,
    ]);
    $assessment->items()->update(['competency_id' => $competency->id]);

    return $assessment;
}

test('mastery combines the released item-response assessments of the grade level', function () {
    recordItemResult(taggedAssessment($this->rizal, $this->science, $this->competency), [1, 2]);
    recordItemResult(taggedAssessment($this->luna, $this->science, $this->competency, AssessmentStatus::Closed), [1]);
    recordItemResult(taggedAssessment($this->rizal, $this->science, $this->competency, AssessmentStatus::Draft), []);
    recordItemResult(taggedAssessment($this->rizal, $this->science, $this->competency, recordsItems: false), []);

    $this->actingAs($this->admin)
        ->get(route('analytics.competencies', ['learning_area_id' => $this->science->id, 'grade_level_id' => $this->grade->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('analytics/competencies')
            ->has('assessments', 2)
            ->where('competencies.0.code', 'SCI-1')
            ->where('competencies.0.mastery', 75)
            ->where('competencies.0.is_least_mastered', false)
        );
});

test('the section filter narrows the analysis to one class', function () {
    recordItemResult(taggedAssessment($this->rizal, $this->science, $this->competency), [1, 2]);
    recordItemResult(taggedAssessment($this->luna, $this->science, $this->competency), []);

    $this->actingAs($this->admin)
        ->get(route('analytics.competencies', ['learning_area_id' => $this->science->id, 'section_id' => $this->luna->id]))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.grade_level_id', $this->grade->id)
            ->where('competencies.0.mastery', 0)
            ->where('competencies.0.is_least_mastered', true)
        );
});

test('without filters the learning area and grade of the latest released assessment are analysed', function () {
    taggedAssessment($this->rizal, $this->science, $this->competency);

    $this->actingAs($this->admin)
        ->get(route('analytics.competencies'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('filters.learning_area_id', $this->science->id)
            ->where('filters.grade_level_id', $this->grade->id)
        );
});

test('a teacher cannot analyse a section they do not handle', function () {
    $teacher = TeachingAssignment::factory()->create(['section_id' => $this->rizal->id])->teacher;

    $this->actingAs($teacher)
        ->get(route('analytics.competencies', ['learning_area_id' => $this->science->id, 'section_id' => $this->luna->id]))
        ->assertSessionHasErrors('section_id');
});

test('the competency analysis is exported as CSV with the learners below the threshold', function () {
    $result = recordItemResult(taggedAssessment($this->rizal, $this->science, $this->competency), [1]);

    $csv = $this->actingAs($this->admin)
        ->get(route('analytics.competencies.export', ['learning_area_id' => $this->science->id, 'grade_level_id' => $this->grade->id]))
        ->assertOk()
        ->streamedContent();

    expect($csv)->toContain('SCI-1')
        ->toContain(',50,Average,Yes,1,"'.$result->learner->full_name.'"');
});
