<?php

namespace App\Actions\Learners;

use App\Enums\LearnerStatus;
use App\Models\Learner;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Builds the learner list query, scoped to the records the user may see.
 */
class FilterLearners
{
    /**
     * @return array{search?: string|null, section_id?: int|null, grade_level_id?: int|null, status?: string|null}
     */
    public function filters(Request $request): array
    {
        return $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'section_id' => ['nullable', 'integer'],
            'grade_level_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::enum(LearnerStatus::class)],
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<Learner>
     */
    public function query(User $user, array $filters): Builder
    {
        return Learner::query()
            ->unless($user->hasSchoolWideAccess(), fn (Builder $query) => $query->inSections($user->handledSectionIds()))
            ->search($filters['search'] ?? null)
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->when($filters['section_id'] ?? null, fn (Builder $query, int $sectionId) => $query->inSections([$sectionId]))
            ->when($filters['grade_level_id'] ?? null, fn (Builder $query, int $gradeLevelId) => $query->whereHas(
                'currentEnrollment.section',
                fn (Builder $section) => $section->where('grade_level_id', $gradeLevelId),
            ));
    }
}
