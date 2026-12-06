<?php

use App\Enums\AssessmentStatus;
use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\Competency;
use App\Models\Enrollment;
use App\Models\Learner;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->section = Section::factory()->create(['school_year_id' => SchoolYear::factory()->active()->create()->id]);
    $this->learner = Enrollment::factory()->create(['section_id' => $this->section->id])->learner;
    $this->admin = User::factory()->admin()->create();
});

/**
 * Record the learner's percentage on a new assessment in their section.
 */
function learnerResult(Learner $learner, Section $section, float $percentage, int $quarter, AssessmentStatus $status = AssessmentStatus::Published): AssessmentResult
{
    $assessment = Assessment::factory()->create(['section_id' => $section->id, 'quarter' => $quarter, 'status' => $status]);

    return AssessmentResult::factory()->create(['assessment_id' => $assessment->id, 'learner_id' => $learner->id, 'percentage' => $percentage]);
}

test('the report averages the learner\'s published results per learning area and quarter', function () {
    $quarterOne = learnerResult($this->learner, $this->section, 80, 1);
    $quarterTwo = learnerResult($this->learner, $this->section, 60, 2);
    $quarterTwo->assessment->update(['learning_area_id' => $quarterOne->assessment->learning_area_id]);
    learnerResult($this->learner, $this->section, 10, 1, AssessmentStatus::Draft);

    $this->actingAs($this->admin)
        ->get(route('analytics.learners.show', $this->learner))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('analytics/learner-report')
            ->has('results', 2)
            ->has('learningAreas', 1)
            ->where('learningAreas.0.quarters.1', 80)
            ->where('learningAreas.0.quarters.2', 60)
            ->where('learningAreas.0.quarters.3', null)
            ->where('learningAreas.0.average', 70)
        );
});

test('competency mastery in the report is the learner\'s own', function () {
    $assessment = Assessment::factory()->published()->withItemResponses()->create(['section_id' => $this->section->id, 'total_items' => 2]);
    $assessment->items()->update(['competency_id' => Competency::factory()->create()->id]);
    recordItemResult($assessment, [1], $this->learner);
    recordItemResult($assessment, [1, 2]);

    $this->actingAs($this->admin)
        ->get(route('analytics.learners.show', $this->learner))
        ->assertInertia(fn (Assert $page) => $page
            ->where('competencies.0.mastery', 50)
            ->where('competencies.0.learners_assessed', 1)
        );
});

test('a teacher who does not handle the learner cannot view the report', function () {
    $this->actingAs(User::factory()->teacher()->create())
        ->get(route('analytics.learners.show', $this->learner))
        ->assertForbidden();
});

test('only school years the learner was enrolled in can be selected', function () {
    $this->actingAs($this->admin)
        ->get(route('analytics.learners.show', [$this->learner, 'school_year_id' => SchoolYear::factory()->create()->id]))
        ->assertSessionHasErrors('school_year_id');
});
