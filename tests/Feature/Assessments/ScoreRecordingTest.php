<?php

use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\Enrollment;
use App\Models\Learner;
use App\Models\User;

beforeEach(function () {
    $this->teacher = User::factory()->teacher()->create();
});

function assessmentWithLearners(User $teacher, int $learners, array $attributes = []): Assessment
{
    $assessment = Assessment::factory()->create(['user_id' => $teacher->id, 'total_items' => 10, ...$attributes]);

    Enrollment::factory()->count($learners)->create(['section_id' => $assessment->section_id]);

    return $assessment;
}

test('raw scores are saved with their percentage', function () {
    $assessment = assessmentWithLearners($this->teacher, 2);
    [$first, $second] = $assessment->section->learners()->pluck('learners.id')->all();

    $this->actingAs($this->teacher)
        ->put(route('assessments.scores.update', $assessment), ['scores' => [
            ['learner_id' => $first, 'score' => 7.5],
            ['learner_id' => $second, 'score' => null],
        ]])
        ->assertSessionHasNoErrors()
        ->assertRedirect(route('assessments.show', $assessment));

    $result = AssessmentResult::query()->sole();

    expect($result->learner_id)->toBe($first)
        ->and($result->score)->toBe(7.5)
        ->and($result->percentage)->toBe(75.0)
        ->and($result->recorded_by)->toBe($this->teacher->id);
});

test('clearing a score removes the recorded result', function () {
    $assessment = assessmentWithLearners($this->teacher, 1);
    $learnerId = $assessment->section->learners()->value('learners.id');
    AssessmentResult::factory()->create(['assessment_id' => $assessment->id, 'learner_id' => $learnerId]);

    $this->actingAs($this->teacher)
        ->put(route('assessments.scores.update', $assessment), ['scores' => [['learner_id' => $learnerId, 'score' => '']]])
        ->assertSessionHasNoErrors();

    expect(AssessmentResult::query()->count())->toBe(0);
});

test('a score cannot exceed the number of items', function () {
    $assessment = assessmentWithLearners($this->teacher, 1);
    $learnerId = $assessment->section->learners()->value('learners.id');

    $this->actingAs($this->teacher)
        ->put(route('assessments.scores.update', $assessment), ['scores' => [['learner_id' => $learnerId, 'score' => 11]]])
        ->assertSessionHasErrors(['scores.0.score' => 'A score cannot be higher than the number of items (10).']);
});

test('scores can only be recorded for learners enrolled in the section', function () {
    $assessment = assessmentWithLearners($this->teacher, 1);
    $outsider = Learner::factory()->create();

    $this->actingAs($this->teacher)
        ->put(route('assessments.scores.update', $assessment), ['scores' => [['learner_id' => $outsider->id, 'score' => 5]]])
        ->assertSessionHasErrors(['scores.0.learner_id' => 'One of the learners is not enrolled in this section.']);
});

test('item responses determine the score when they are recorded', function () {
    $assessment = assessmentWithLearners($this->teacher, 2, ['records_item_responses' => true, 'total_items' => 5]);
    [$present, $absent] = $assessment->section->learners()->pluck('learners.id')->all();

    $this->actingAs($this->teacher)
        ->put(route('assessments.scores.update', $assessment), ['scores' => [
            ['learner_id' => $present, 'absent' => false, 'correct_items' => [1, 2, 4]],
            ['learner_id' => $absent, 'absent' => true, 'correct_items' => []],
        ]])
        ->assertSessionHasNoErrors();

    $result = AssessmentResult::query()->sole();
    $responses = $result->itemResponses()->with('item')->get()->mapWithKeys(fn ($response) => [$response->item->number => $response->is_correct]);

    expect($result->learner_id)->toBe($present)
        ->and($result->score)->toBe(3.0)
        ->and($result->percentage)->toBe(60.0)
        ->and($responses->sortKeys()->all())->toBe([1 => true, 2 => true, 3 => false, 4 => true, 5 => false]);
});

test('re-encoding item responses updates the existing responses', function () {
    $assessment = assessmentWithLearners($this->teacher, 1, ['records_item_responses' => true, 'total_items' => 3]);
    $learnerId = $assessment->section->learners()->value('learners.id');

    foreach ([[1, 2, 3], [2]] as $correctItems) {
        $this->actingAs($this->teacher)->put(route('assessments.scores.update', $assessment), ['scores' => [
            ['learner_id' => $learnerId, 'absent' => false, 'correct_items' => $correctItems],
        ]]);
    }

    $result = AssessmentResult::query()->sole();

    expect($result->score)->toBe(1.0)
        ->and($result->itemResponses()->count())->toBe(3)
        ->and($result->itemResponses()->where('is_correct', true)->count())->toBe(1);
});

test('only the teacher who gave the assessment can encode its scores', function () {
    $assessment = assessmentWithLearners($this->teacher, 1);
    $learnerId = $assessment->section->learners()->value('learners.id');

    $this->actingAs(User::factory()->teacher()->create())
        ->put(route('assessments.scores.update', $assessment), ['scores' => [['learner_id' => $learnerId, 'score' => 5]]])
        ->assertForbidden();
});
