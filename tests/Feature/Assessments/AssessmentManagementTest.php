<?php

use App\Enums\AssessmentStatus;
use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\Competency;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\TeachingAssignment;
use App\Models\User;

beforeEach(function () {
    $this->schoolYear = SchoolYear::factory()->active()->create();
    $this->assignment = TeachingAssignment::factory()->create([
        'section_id' => Section::factory()->create(['school_year_id' => $this->schoolYear->id])->id,
    ]);
    $this->teacher = $this->assignment->teacher;
});

/**
 * @return array<string, mixed>
 */
function assessmentPayload(TeachingAssignment $assignment, array $overrides = []): array
{
    return [
        'section_id' => $assignment->section_id,
        'learning_area_id' => $assignment->learning_area_id,
        'quarter' => 1,
        'type' => 'summative',
        'title' => 'Summative Test No. 1',
        'total_items' => 15,
        'records_item_responses' => '1',
        ...$overrides,
    ];
}

test('a teacher creates an assessment for a class they teach', function () {
    $this->actingAs($this->teacher)
        ->post(route('assessments.store'), assessmentPayload($this->assignment))
        ->assertSessionHasNoErrors();

    $assessment = Assessment::query()->sole();

    expect($assessment->user_id)->toBe($this->teacher->id)
        ->and($assessment->status)->toBe(AssessmentStatus::Draft)
        ->and($assessment->records_item_responses)->toBeTrue()
        ->and($assessment->items()->pluck('number')->all())->toBe(range(1, 15));
});

test('a teacher cannot create an assessment for a class they do not teach', function () {
    $otherAssignment = TeachingAssignment::factory()->create();

    $this->actingAs($this->teacher)
        ->post(route('assessments.store'), assessmentPayload($otherAssignment))
        ->assertSessionHasErrors(['section_id' => 'You are not assigned to teach this learning area in this section.']);

    expect(Assessment::query()->count())->toBe(0);
});

test('a teacher without teaching assignments cannot create assessments', function () {
    $this->actingAs(User::factory()->teacher()->create())
        ->post(route('assessments.store'), assessmentPayload($this->assignment))
        ->assertForbidden();
});

test('the number of items cannot change after scores are recorded', function () {
    $assessment = Assessment::factory()->create([
        'user_id' => $this->teacher->id,
        'section_id' => $this->assignment->section_id,
        'learning_area_id' => $this->assignment->learning_area_id,
        'total_items' => 20,
    ]);
    AssessmentResult::factory()->create(['assessment_id' => $assessment->id]);

    $this->actingAs($this->teacher)
        ->put(route('assessments.update', $assessment), assessmentPayload($this->assignment, ['total_items' => 25, 'records_item_responses' => '0']))
        ->assertSessionHasErrors(['total_items' => 'This cannot be changed after scores have been recorded.']);

    expect($assessment->refresh()->total_items)->toBe(20);
});

test('reducing the number of items removes the extra item rows', function () {
    $assessment = Assessment::factory()->create([
        'user_id' => $this->teacher->id,
        'section_id' => $this->assignment->section_id,
        'learning_area_id' => $this->assignment->learning_area_id,
        'total_items' => 20,
    ]);

    $this->actingAs($this->teacher)
        ->put(route('assessments.update', $assessment), assessmentPayload($this->assignment, ['total_items' => 10]))
        ->assertSessionHasNoErrors();

    expect($assessment->items()->count())->toBe(10);
});

test('teachers cannot view assessments of sections they do not handle', function () {
    $assessment = Assessment::factory()->create();

    $this->actingAs($this->teacher)->get(route('assessments.show', $assessment))->assertForbidden();
});

test('the adviser of the section can view assessments given by other teachers', function () {
    $assessment = Assessment::factory()->create(['section_id' => $this->assignment->section_id]);
    $adviser = User::factory()->teacher()->create();
    $this->assignment->section->update(['adviser_id' => $adviser->id]);

    expect($adviser->can('view', $assessment))->toBeTrue()
        ->and($adviser->can('update', $assessment))->toBeFalse();
});

test('items are tagged with competencies from the same learning area and grade level', function () {
    $assessment = Assessment::factory()->create([
        'user_id' => $this->teacher->id,
        'section_id' => $this->assignment->section_id,
        'learning_area_id' => $this->assignment->learning_area_id,
        'total_items' => 3,
    ]);
    $competency = Competency::factory()->create([
        'learning_area_id' => $assessment->learning_area_id,
        'grade_level_id' => $assessment->section->grade_level_id,
    ]);

    $this->actingAs($this->teacher)
        ->put(route('assessments.items.update', $assessment), ['items' => [
            ['number' => 1, 'competency_id' => $competency->id],
            ['number' => 2, 'competency_id' => $competency->id],
            ['number' => 3, 'competency_id' => null],
        ]])
        ->assertSessionHasNoErrors();

    expect($assessment->items()->pluck('competency_id', 'number')->all())
        ->toBe([1 => $competency->id, 2 => $competency->id, 3 => null]);
});

test('competencies from another learning area cannot be used', function () {
    $assessment = Assessment::factory()->create([
        'user_id' => $this->teacher->id,
        'section_id' => $this->assignment->section_id,
        'learning_area_id' => $this->assignment->learning_area_id,
        'total_items' => 3,
    ]);
    $foreign = Competency::factory()->create(['grade_level_id' => $assessment->section->grade_level_id]);

    $this->actingAs($this->teacher)
        ->put(route('assessments.items.update', $assessment), ['items' => [['number' => 1, 'competency_id' => $foreign->id]]])
        ->assertSessionHasErrors(['items.0.competency_id' => 'The competency must belong to the same learning area and grade level.']);
});

test('a closed assessment is locked until an administrator reopens it', function () {
    $assessment = Assessment::factory()->published()->create(['user_id' => $this->teacher->id]);

    $this->actingAs($this->teacher)
        ->patch(route('assessments.status.update', $assessment), ['status' => 'closed'])
        ->assertSessionHasNoErrors();

    expect($assessment->refresh()->status)->toBe(AssessmentStatus::Closed);

    $this->actingAs($this->teacher)->get(route('assessments.scores.edit', $assessment))->assertForbidden();
    $this->actingAs($this->teacher)
        ->patch(route('assessments.status.update', $assessment), ['status' => 'published'])
        ->assertForbidden();

    $this->actingAs(User::factory()->admin()->create())
        ->patch(route('assessments.status.update', $assessment), ['status' => 'published'])
        ->assertSessionHasNoErrors();

    expect($assessment->refresh()->status)->toBe(AssessmentStatus::Published);
});

test('an assessment with recorded scores cannot be deleted', function () {
    $assessment = Assessment::factory()->create(['user_id' => $this->teacher->id]);
    AssessmentResult::factory()->create(['assessment_id' => $assessment->id]);

    $this->actingAs($this->teacher)->delete(route('assessments.destroy', $assessment))->assertForbidden();

    expect($assessment->exists())->toBeTrue();
});

test('teachers only see assessments they gave or for sections they handle', function () {
    $own = Assessment::factory()->create(['user_id' => $this->teacher->id]);
    $inHandledSection = Assessment::factory()->create(['section_id' => $this->assignment->section_id]);
    Assessment::factory()->create();

    $this->actingAs($this->teacher)
        ->get(route('assessments.index'))
        ->assertInertia(fn ($page) => $page
            ->component('assessments/index')
            ->where('assessments.data', fn ($rows) => collect($rows)->pluck('id')->sort()->values()->all() === collect([$own->id, $inHandledSection->id])->sort()->values()->all()),
        );
});
