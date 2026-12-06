<?php

use App\Models\Enrollment;
use App\Models\GradeLevel;
use App\Models\Learner;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\UploadedFile;

function csvUpload(array $rows): UploadedFile
{
    $lines = array_map(fn (array $row) => implode(',', $row), $rows);

    return UploadedFile::fake()->createWithContent('learners.csv', implode("\n", $lines));
}

beforeEach(function () {
    $this->schoolYear = SchoolYear::factory()->active()->create();
    $this->section = Section::factory()->create([
        'school_year_id' => $this->schoolYear->id,
        'grade_level_id' => GradeLevel::factory()->create(['level' => 7, 'name' => 'Grade 7'])->id,
        'name' => 'Rizal',
    ]);
});

test('an administrator imports learners and receives a report of invalid rows', function () {
    $admin = User::factory()->admin()->create();
    $existing = Learner::factory()->create(['lrn' => '111111111111', 'first_name' => 'Old']);

    $file = csvUpload([
        ['lrn', 'last_name', 'first_name', 'sex', 'grade_level', 'section', 'guardian_name', 'guardian_relationship', 'guardian_mobile', 'guardian_sms_consent'],
        ['111111111111', 'Santos', 'Updated', 'F', '7', 'rizal', 'Ana Santos', 'Mother', '+639171234567', 'yes'],
        ['222222222222', 'Reyes', 'Jose', 'male', '7', 'Rizal', '', '', '', ''],
        ['333', 'Bad', 'Lrn', 'male', '7', 'Rizal', '', '', '', ''],
        ['444444444444', 'No', 'Section', 'male', '8', 'Mabini', '', '', '', ''],
    ]);

    $this->actingAs($admin)
        ->post(route('learners.import.store'), ['file' => $file])
        ->assertSessionHasNoErrors()
        ->assertSessionHas('importResult', fn (array $result) => $result['created'] === 1
            && $result['updated'] === 1
            && collect($result['errors'])->pluck('row')->all() === [4, 5]
            && $result['errors'][1]['messages'] === ['Section "Mabini" of Grade 8 does not exist in the active school year.']);

    $existing->refresh();
    $guardian = $existing->guardians()->sole();

    expect($existing->first_name)->toBe('Updated')
        ->and($existing->sex->value)->toBe('female')
        ->and($existing->enrollments()->sole()->section_id)->toBe($this->section->id)
        ->and($guardian->mobile_number)->toBe('09171234567')
        ->and($guardian->sms_consent)->toBeTrue()
        ->and(Learner::query()->where('lrn', '222222222222')->exists())->toBeTrue()
        ->and(Learner::query()->where('lrn', '444444444444')->exists())->toBeFalse();
});

test('a file missing required columns is rejected', function () {
    $admin = User::factory()->admin()->create();

    $this->actingAs($admin)
        ->post(route('learners.import.store'), ['file' => csvUpload([['lrn', 'last_name'], ['123456789012', 'Santos']])])
        ->assertSessionHasErrors(['file' => 'Missing required columns: first_name, sex, grade_level, section']);
});

test('teachers cannot import learners', function () {
    $teacher = User::factory()->teacher()->create();

    $this->actingAs($teacher)
        ->post(route('learners.import.store'), ['file' => csvUpload([['lrn']])])
        ->assertForbidden();
});

test('the export only contains learners the user may see', function () {
    $this->section->update(['adviser_id' => ($adviser = User::factory()->teacher()->create())->id]);
    $visible = Enrollment::factory()->create(['section_id' => $this->section->id])->learner;
    $hidden = Enrollment::factory()->create(['section_id' => Section::factory()->create(['school_year_id' => $this->schoolYear->id])->id])->learner;

    $csv = $this->actingAs($adviser)->get(route('learners.export'))->assertOk()->streamedContent();

    expect($csv)->toContain($visible->lrn)
        ->not->toContain($hidden->lrn);
});
