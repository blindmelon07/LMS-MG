<?php

use App\Models\Enrollment;
use App\Models\GradeLevel;
use App\Models\LearningArea;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\TeachingAssignment;
use App\Models\User;

test('activating a school year deactivates the previous one', function () {
    $admin = User::factory()->admin()->create();
    $current = SchoolYear::factory()->active()->create(['name' => '2025-2026']);
    $next = SchoolYear::factory()->create(['name' => '2026-2027']);

    $this->actingAs($admin)->patch(route('admin.school-years.activate', $next));

    expect($next->refresh()->is_active)->toBeTrue()
        ->and($current->refresh()->is_active)->toBeFalse();
});

test('school year names must follow the YYYY-YYYY format', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('admin.school-years.store'), ['name' => 'SY 2026'])
        ->assertSessionHasErrors(['name' => 'Use the format YYYY-YYYY, e.g. 2026-2027.']);
});

test('a teacher can advise only one section per school year', function () {
    $admin = User::factory()->admin()->create();
    $teacher = User::factory()->teacher()->create();
    $schoolYear = SchoolYear::factory()->active()->create();
    $gradeLevel = GradeLevel::factory()->create();
    Section::factory()->create([
        'school_year_id' => $schoolYear->id,
        'grade_level_id' => $gradeLevel->id,
        'name' => 'Rizal',
        'adviser_id' => $teacher->id,
    ]);

    $this->actingAs($admin)
        ->post(route('admin.sections.store'), [
            'school_year_id' => $schoolYear->id,
            'grade_level_id' => $gradeLevel->id,
            'name' => 'Bonifacio',
            'adviser_id' => $teacher->id,
        ])
        ->assertSessionHasErrors(['adviser_id' => 'This teacher is already an adviser of another section this school year.']);
});

test('section names are unique within a grade level and school year', function () {
    $admin = User::factory()->admin()->create();
    $section = Section::factory()->create(['name' => 'Rizal']);

    $this->actingAs($admin)
        ->post(route('admin.sections.store'), [
            'school_year_id' => $section->school_year_id,
            'grade_level_id' => $section->grade_level_id,
            'name' => 'Rizal',
        ])
        ->assertSessionHasErrors(['name' => 'This grade level already has a section with that name.']);
});

test('a section with enrolled learners cannot be deleted', function () {
    $admin = User::factory()->admin()->create();
    $enrollment = Enrollment::factory()->create();

    $this->actingAs($admin)
        ->delete(route('admin.sections.destroy', $enrollment->section_id))
        ->assertStatus(422);

    expect(Section::query()->whereKey($enrollment->section_id)->exists())->toBeTrue();
});

test('a learning area can have only one teacher per section', function () {
    $admin = User::factory()->admin()->create();
    $assignment = TeachingAssignment::factory()->create();
    $otherTeacher = User::factory()->teacher()->create();

    $this->actingAs($admin)
        ->post(route('admin.teaching-assignments.store', $assignment->section_id), [
            'user_id' => $otherTeacher->id,
            'learning_area_id' => $assignment->learning_area_id,
        ])
        ->assertSessionHasErrors(['learning_area_id' => 'This learning area already has an assigned teacher in this section.']);
});

test('only teachers can be assigned to teach a learning area', function () {
    $admin = User::factory()->admin()->create();
    $section = Section::factory()->create();
    $schoolHead = User::factory()->schoolHead()->create();

    $this->actingAs($admin)
        ->post(route('admin.teaching-assignments.store', $section), [
            'user_id' => $schoolHead->id,
            'learning_area_id' => LearningArea::factory()->create()->id,
        ])
        ->assertSessionHasErrors('user_id');
});

test('teachers cannot manage the academic setup', function () {
    $teacher = User::factory()->teacher()->create();

    $this->actingAs($teacher)
        ->post(route('admin.school-years.store'), ['name' => '2030-2031'])
        ->assertForbidden();
});
