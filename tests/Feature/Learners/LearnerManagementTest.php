<?php

use App\Enums\LearnerStatus;
use App\Models\Enrollment;
use App\Models\Learner;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\TeachingAssignment;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * @return array{schoolYear: SchoolYear, adviser: User, section: Section, otherSection: Section}
 */
function schoolSetup(): array
{
    $schoolYear = SchoolYear::factory()->active()->create();
    $adviser = User::factory()->teacher()->create();

    return [
        'schoolYear' => $schoolYear,
        'adviser' => $adviser,
        'section' => Section::factory()->create(['school_year_id' => $schoolYear->id, 'adviser_id' => $adviser->id]),
        'otherSection' => Section::factory()->create(['school_year_id' => $schoolYear->id]),
    ];
}

function enrollLearner(Section $section): Learner
{
    return Enrollment::factory()->create(['section_id' => $section->id])->learner;
}

/**
 * @return array<string, mixed>
 */
function learnerPayload(array $overrides = []): array
{
    return [
        'lrn' => '123456789012',
        'last_name' => 'Dela Cruz',
        'first_name' => 'Juan',
        'sex' => 'male',
        'status' => LearnerStatus::Active->value,
        'guardians' => [
            ['name' => 'Maria Dela Cruz', 'relationship' => 'Mother', 'mobile_number' => '+639171234567', 'sms_consent' => '1'],
        ],
        ...$overrides,
    ];
}

test('teachers only see learners in sections they advise or teach', function () {
    ['section' => $section, 'otherSection' => $otherSection, 'adviser' => $adviser] = schoolSetup();
    $taughtSection = Section::factory()->create(['school_year_id' => $section->school_year_id]);
    TeachingAssignment::factory()->create(['user_id' => $adviser->id, 'section_id' => $taughtSection->id]);

    $advised = enrollLearner($section);
    $taught = enrollLearner($taughtSection);
    enrollLearner($otherSection);

    $this->actingAs($adviser)
        ->get(route('learners.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('learners/index', shouldExist: false)
            ->has('learners.data', 2)
            ->where('learners.data', fn ($learners) => collect($learners)->pluck('id')->sort()->values()->all() === collect([$advised->id, $taught->id])->sort()->values()->all()),
        );
});

test('the school head sees all learners', function () {
    ['section' => $section, 'otherSection' => $otherSection] = schoolSetup();
    enrollLearner($section);
    enrollLearner($otherSection);

    $this->actingAs(User::factory()->schoolHead()->create())
        ->get(route('learners.index'))
        ->assertInertia(fn (Assert $page) => $page->component('learners/index', shouldExist: false)->has('learners.data', 2));
});

test('teachers cannot view learners outside their sections', function () {
    ['adviser' => $adviser, 'otherSection' => $otherSection] = schoolSetup();
    $learner = enrollLearner($otherSection);

    $this->actingAs($adviser)->get(route('learners.show', $learner))->assertForbidden();
});

test('an adviser can create a learner in their advisory section', function () {
    ['adviser' => $adviser, 'section' => $section] = schoolSetup();

    $this->actingAs($adviser)
        ->post(route('learners.store'), learnerPayload(['section_id' => $section->id]))
        ->assertSessionHasNoErrors();

    $learner = Learner::query()->where('lrn', '123456789012')->sole();
    $guardian = $learner->guardians()->sole();

    expect($learner->enrollments()->sole()->section_id)->toBe($section->id)
        ->and($guardian->mobile_number)->toBe('09171234567')
        ->and($guardian->sms_consent)->toBeTrue()
        ->and((bool) $guardian->pivot->is_primary)->toBeTrue();
});

test('an adviser cannot enroll a learner in another section', function () {
    ['adviser' => $adviser, 'otherSection' => $otherSection] = schoolSetup();

    $this->actingAs($adviser)
        ->post(route('learners.store'), learnerPayload(['section_id' => $otherSection->id]))
        ->assertSessionHasErrors(['section_id' => 'You can only enroll learners in your advisory section.']);

    expect(Learner::query()->count())->toBe(0);
});

test('subject teachers who are not advisers cannot create learners', function () {
    ['section' => $section] = schoolSetup();
    $teacher = User::factory()->teacher()->create();
    TeachingAssignment::factory()->create(['user_id' => $teacher->id, 'section_id' => $section->id]);

    $this->actingAs($teacher)
        ->post(route('learners.store'), learnerPayload(['section_id' => $section->id]))
        ->assertForbidden();
});

test('the lrn must be twelve digits and unique', function () {
    ['section' => $section] = schoolSetup();
    Learner::factory()->create(['lrn' => '123456789012']);
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('learners.store'), learnerPayload(['section_id' => $section->id]))
        ->assertSessionHasErrors(['lrn' => 'The lrn has already been taken.']);

    $this->actingAs($admin)
        ->post(route('learners.store'), learnerPayload(['lrn' => '12345', 'section_id' => $section->id]))
        ->assertSessionHasErrors(['lrn' => 'The lrn field must be 12 digits.']);
});

test('updating a learner syncs guardians and keeps consent unchecked when omitted', function () {
    ['adviser' => $adviser, 'section' => $section] = schoolSetup();
    $learner = enrollLearner($section);
    $kept = $learner->guardians()->create(['name' => 'Kept', 'relationship' => 'Father', 'mobile_number' => '09170000000', 'sms_consent' => true], ['is_primary' => true]);
    $removed = $learner->guardians()->create(['name' => 'Removed', 'relationship' => 'Aunt']);

    $this->actingAs($adviser)
        ->put(route('learners.update', $learner), learnerPayload([
            'lrn' => $learner->lrn,
            'guardians' => [['id' => $kept->id, 'name' => 'Kept', 'relationship' => 'Father', 'mobile_number' => '09170000000']],
        ]))
        ->assertSessionHasNoErrors();

    expect($learner->guardians()->pluck('guardians.id')->all())->toBe([$kept->id])
        ->and($kept->refresh()->sms_consent)->toBeFalse()
        ->and($removed->exists)->toBeTrue();
});

test('guardian contact numbers are hidden from subject teachers', function () {
    ['section' => $section] = schoolSetup();
    $teacher = User::factory()->teacher()->create();
    TeachingAssignment::factory()->create(['user_id' => $teacher->id, 'section_id' => $section->id]);
    $learner = enrollLearner($section);
    $learner->guardians()->create(['name' => 'Parent', 'relationship' => 'Mother', 'mobile_number' => '09171234567']);

    $this->actingAs($teacher)
        ->get(route('learners.show', $learner))
        ->assertInertia(fn (Assert $page) => $page
            ->component('learners/show', shouldExist: false)
            ->where('learner.guardians.0.mobile_number', null),
        );
});
