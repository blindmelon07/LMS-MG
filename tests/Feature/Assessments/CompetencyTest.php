<?php

use App\Models\AssessmentItem;
use App\Models\Competency;
use App\Models\GradeLevel;
use App\Models\LearningArea;
use App\Models\User;

test('a teacher adds a competency', function () {
    $learningArea = LearningArea::factory()->create();
    $gradeLevel = GradeLevel::factory()->create();

    $this->actingAs(User::factory()->teacher()->create())
        ->post(route('competencies.store'), [
            'learning_area_id' => $learningArea->id,
            'grade_level_id' => $gradeLevel->id,
            'quarter' => 2,
            'code' => 'M7AL-IIa-1',
            'description' => 'Represents real-life situations using algebraic expressions.',
        ])
        ->assertSessionHasNoErrors();

    expect(Competency::query()->sole()->only(['code', 'quarter']))->toBe(['code' => 'M7AL-IIa-1', 'quarter' => 2]);
});

test('competency codes are unique within a learning area and grade level', function () {
    $existing = Competency::factory()->create(['code' => 'M7AL-IIa-1']);

    $this->actingAs(User::factory()->teacher()->create())
        ->post(route('competencies.store'), [
            'learning_area_id' => $existing->learning_area_id,
            'grade_level_id' => $existing->grade_level_id,
            'quarter' => 2,
            'code' => 'M7AL-IIa-1',
            'description' => 'Duplicate.',
        ])
        ->assertSessionHasErrors(['code' => 'This code is already used in this learning area and grade level.']);
});

test('school heads can view but not change competencies', function () {
    $schoolHead = User::factory()->schoolHead()->create();
    $competency = Competency::factory()->create();

    $this->actingAs($schoolHead)->get(route('competencies.index'))->assertOk();
    $this->actingAs($schoolHead)->delete(route('competencies.destroy', $competency))->assertForbidden();
});

test('a competency used by assessment items cannot be deleted', function () {
    $competency = Competency::factory()->create();
    AssessmentItem::factory()->create(['competency_id' => $competency->id]);

    $this->actingAs(User::factory()->admin()->create())
        ->delete(route('competencies.destroy', $competency))
        ->assertStatus(422);

    expect($competency->exists())->toBeTrue();
});
