<?php

namespace App\Actions\Learners;

use App\Models\Enrollment;
use App\Models\Learner;
use App\Models\Section;
use App\Support\Audit;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Creates or updates a learner profile together with guardians and enrollment.
 */
class SaveLearner
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function handle(array $data, ?Learner $learner = null): Learner
    {
        return DB::transaction(function () use ($data, $learner) {
            $profile = Arr::only($data, ['lrn', 'last_name', 'first_name', 'middle_name', 'extension_name', 'sex', 'birthdate', 'address', 'status']);

            $isNew = $learner === null;
            $learner ??= new Learner;
            $learner->fill($profile)->save();

            if (array_key_exists('guardians', $data)) {
                $this->syncGuardians($learner, $data['guardians']);
            }

            if (filled($data['section_id'] ?? null)) {
                $this->enroll($learner, Section::query()->whereKey($data['section_id'])->firstOrFail());
            }

            Audit::record(
                $isNew ? 'learner.created' : 'learner.updated',
                $learner,
                ($isNew ? 'Created' : 'Updated')." learner profile of {$learner->full_name}",
            );

            return $learner;
        });
    }

    /**
     * Place the learner in a section, replacing any enrollment in the same school year.
     */
    public function enroll(Learner $learner, Section $section): Enrollment
    {
        return Enrollment::query()->updateOrCreate(
            ['learner_id' => $learner->id, 'school_year_id' => $section->school_year_id],
            ['section_id' => $section->id],
        );
    }

    /**
     * @param  array<int, array<string, mixed>>  $guardians
     */
    private function syncGuardians(Learner $learner, array $guardians): void
    {
        $existing = $learner->guardians()->get()->keyBy('id');
        $keptIds = [];

        foreach (array_values($guardians) as $index => $attributes) {
            $values = [
                'sms_consent' => false,
                'is_verified' => false,
                'mobile_number' => null,
                ...Arr::only($attributes, ['name', 'relationship', 'mobile_number', 'sms_consent', 'is_verified']),
            ];
            $guardian = $existing->get($attributes['id'] ?? null);

            if ($guardian !== null) {
                $guardian->update($values);
            } else {
                $guardian = $learner->guardians()->create($values, ['is_primary' => $index === 0]);
            }

            $keptIds[] = $guardian->id;
        }

        $removed = $existing->keys()->diff($keptIds);

        if ($removed->isNotEmpty()) {
            $learner->guardians()->detach($removed->all());
        }
    }
}
