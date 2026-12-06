<?php

namespace App\Actions\Learners;

use App\Enums\LearnerStatus;
use App\Enums\Sex;
use App\Models\Guardian;
use App\Models\Learner;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Rules\PhilippineMobileNumber;
use App\Support\Audit;
use App\Support\PhMobileNumber;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use RuntimeException;
use SplFileObject;

/**
 * Imports learner records from a CSV file into the active school year.
 * Learners are matched by LRN; invalid rows are skipped and reported.
 */
class ImportLearners
{
    public function __construct(private SaveLearner $saveLearner) {}

    /**
     * @return array{created: int, updated: int, errors: array<int, array{row: int, messages: array<int, string>}>}
     */
    public function handle(string $path): array
    {
        $schoolYear = SchoolYear::active() ?? throw new RuntimeException('Set an active school year before importing learners.');

        $sections = Section::query()
            ->where('school_year_id', $schoolYear->id)
            ->with('gradeLevel:id,level')
            ->get()
            ->keyBy(fn (Section $section) => $section->gradeLevel->level.'|'.mb_strtolower($section->name));

        $file = new SplFileObject($path);
        $file->setFlags(SplFileObject::READ_CSV | SplFileObject::SKIP_EMPTY | SplFileObject::READ_AHEAD | SplFileObject::DROP_NEW_LINE);

        $header = $this->readHeader($file);
        $result = ['created' => 0, 'updated' => 0, 'errors' => []];
        $rowNumber = 1;

        foreach ($file as $index => $values) {
            if ($index === 0 || ! is_array($values) || $values === [null]) {
                continue;
            }

            $rowNumber = $index + 1;
            $row = array_combine($header, array_pad(array_slice($values, 0, count($header)), count($header), null));
            $row = array_map(fn ($value) => is_string($value) ? trim($value) : $value, $row + array_fill_keys(LearnerCsv::COLUMNS, null));

            $errors = $this->importRow($row, $sections, $result);

            if ($errors !== []) {
                $result['errors'][] = ['row' => $rowNumber, 'messages' => $errors];
            }
        }

        Audit::record('learner.imported', null, "Imported learners: {$result['created']} created, {$result['updated']} updated, ".count($result['errors']).' rows skipped');

        return $result;
    }

    /**
     * @return array<int, string>
     */
    private function readHeader(SplFileObject $file): array
    {
        $file->rewind();
        $header = $file->current();

        if (! is_array($header)) {
            throw new RuntimeException('The file is empty.');
        }

        $header = array_map(fn ($column) => mb_strtolower(trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $column))), $header);
        $missing = array_diff(LearnerCsv::REQUIRED_COLUMNS, $header);

        if ($missing !== []) {
            throw new RuntimeException('Missing required columns: '.implode(', ', $missing));
        }

        return $header;
    }

    /**
     * @param  array<string, string|null>  $row
     * @param  Collection<string, Section>  $sections
     * @param  array{created: int, updated: int, errors: array<int, mixed>}  $result
     * @return array<int, string>
     */
    private function importRow(array $row, Collection $sections, array &$result): array
    {
        $row['sex'] = mb_strtolower((string) ($row['sex'] ?? ''));
        $row['sex'] = match ($row['sex']) {
            'm' => Sex::Male->value,
            'f' => Sex::Female->value,
            default => $row['sex'],
        };
        $row['status'] = mb_strtolower((string) ($row['status'] ?? '')) ?: LearnerStatus::Active->value;

        $validator = Validator::make($row, [
            'lrn' => ['required', 'digits:12'],
            'last_name' => ['required', 'string', 'max:100'],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'extension_name' => ['nullable', 'string', 'max:10'],
            'sex' => ['required', Rule::enum(Sex::class)],
            'birthdate' => ['nullable', 'date'],
            'address' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::enum(LearnerStatus::class)],
            'grade_level' => ['required', 'integer'],
            'section' => ['required', 'string'],
            'guardian_name' => ['nullable', 'string', 'max:150'],
            'guardian_mobile' => ['nullable', new PhilippineMobileNumber],
        ]);

        $errors = $validator->errors()->all();
        $section = $sections->get(((int) $row['grade_level']).'|'.mb_strtolower((string) $row['section']));

        if ($errors === [] && $section === null) {
            $errors[] = "Section \"{$row['section']}\" of Grade {$row['grade_level']} does not exist in the active school year.";
        }

        if ($errors !== []) {
            return $errors;
        }

        DB::transaction(function () use ($row, $section, &$result) {
            $learner = Learner::query()->firstOrNew(['lrn' => $row['lrn']]);
            $learner->exists ? $result['updated']++ : $result['created']++;

            $learner->fill([
                'last_name' => $row['last_name'],
                'first_name' => $row['first_name'],
                'middle_name' => $row['middle_name'] ?: null,
                'extension_name' => $row['extension_name'] ?: null,
                'sex' => $row['sex'],
                'birthdate' => $row['birthdate'] ?: null,
                'address' => $row['address'] ?: null,
                'status' => $row['status'],
            ])->save();

            $this->saveLearner->enroll($learner, $section);

            if (filled($row['guardian_name'] ?? null)) {
                $this->attachGuardian($learner, $row);
            }
        });

        return [];
    }

    /**
     * @param  array<string, string|null>  $row
     */
    private function attachGuardian(Learner $learner, array $row): void
    {
        $guardian = $learner->guardians()->where('name', $row['guardian_name'])->first() ?? new Guardian;

        $guardian->fill([
            'name' => $row['guardian_name'],
            'relationship' => $row['guardian_relationship'] ?: 'Guardian',
            'mobile_number' => PhMobileNumber::normalize($row['guardian_mobile'] ?? null),
            'sms_consent' => filter_var($row['guardian_sms_consent'] ?? false, FILTER_VALIDATE_BOOLEAN),
        ])->save();

        if (! $guardian->wasRecentlyCreated) {
            return;
        }

        $learner->guardians()->attach($guardian->id, ['is_primary' => $learner->guardians()->doesntExist()]);
    }
}
