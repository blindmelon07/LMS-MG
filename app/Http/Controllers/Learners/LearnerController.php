<?php

namespace App\Http\Controllers\Learners;

use App\Actions\Learners\FilterLearners;
use App\Actions\Learners\SaveLearner;
use App\Enums\LearnerStatus;
use App\Enums\Sex;
use App\Http\Controllers\Controller;
use App\Http\Requests\Learners\LearnerRequest;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\Learner;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class LearnerController extends Controller
{
    public function index(Request $request, FilterLearners $filterLearners): Response
    {
        $filters = $filterLearners->filters($request);

        $learners = $filterLearners->query($request->user(), $filters)
            ->with('currentEnrollment.section.gradeLevel')
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (Learner $learner) => [
                'id' => $learner->id,
                'lrn' => $learner->lrn,
                'full_name' => $learner->full_name,
                'sex' => $learner->sex->value,
                'status' => $learner->status->value,
                'section' => $learner->currentEnrollment?->section->displayName(),
            ]);

        return Inertia::render('learners/index', [
            'learners' => $learners,
            'filters' => $filters,
            'sections' => $this->visibleSections($request->user()),
            'statuses' => array_column(LearnerStatus::cases(), 'value'),
            'can' => [
                'create' => $request->user()->can('create', Learner::class),
                'import' => $request->user()->can('import', Learner::class),
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Learner::class);

        return Inertia::render('learners/form', [
            'learner' => null,
            ...$this->formOptions($request->user()),
        ]);
    }

    public function store(LearnerRequest $request, SaveLearner $saveLearner): RedirectResponse
    {
        $learner = $saveLearner->handle($request->validated());

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Learner profile saved.')]);

        return to_route('learners.show', $learner);
    }

    public function show(Request $request, Learner $learner): Response
    {
        Gate::authorize('view', $learner);

        $learner->load([
            'guardians',
            'enrollments' => fn ($query) => $query->with(['section.gradeLevel', 'schoolYear'])->latest('id'),
        ]);

        return Inertia::render('learners/show', [
            'learner' => [
                ...$learner->only(['id', 'lrn', 'full_name', 'last_name', 'first_name', 'middle_name', 'extension_name', 'address']),
                'sex' => $learner->sex->value,
                'status' => $learner->status->value,
                'birthdate' => $learner->birthdate?->toDateString(),
                'guardians' => $this->guardiansFor($request->user(), $learner),
                'enrollments' => $learner->enrollments->map(fn (Enrollment $enrollment) => [
                    'id' => $enrollment->id,
                    'school_year' => $enrollment->schoolYear->name,
                    'section' => $enrollment->section->displayName(),
                ]),
            ],
            'can' => ['update' => $request->user()->can('update', $learner)],
        ]);
    }

    public function edit(Request $request, Learner $learner): Response
    {
        Gate::authorize('update', $learner);

        $learner->load(['guardians', 'currentEnrollment']);

        return Inertia::render('learners/form', [
            'learner' => [
                ...$learner->only(['id', 'lrn', 'last_name', 'first_name', 'middle_name', 'extension_name', 'address']),
                'sex' => $learner->sex->value,
                'status' => $learner->status->value,
                'birthdate' => $learner->birthdate?->toDateString(),
                'section_id' => $learner->currentEnrollment?->section_id,
                'guardians' => $learner->guardians->map(fn (Guardian $guardian) => $guardian->only(['id', 'name', 'relationship', 'mobile_number', 'sms_consent', 'is_verified'])),
            ],
            ...$this->formOptions($request->user()),
        ]);
    }

    public function update(LearnerRequest $request, Learner $learner, SaveLearner $saveLearner): RedirectResponse
    {
        $saveLearner->handle($request->validated(), $learner);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Learner profile updated.')]);

        return to_route('learners.show', $learner);
    }

    /**
     * Guardian contact details are limited to school-wide staff and the learner's adviser.
     *
     * @return array<int, array<string, mixed>>
     */
    private function guardiansFor(User $user, Learner $learner): array
    {
        $canSeeContacts = $user->can('update', $learner) || $user->hasSchoolWideAccess();

        return $learner->guardians->map(fn (Guardian $guardian) => [
            'id' => $guardian->id,
            'name' => $guardian->name,
            'relationship' => $guardian->relationship,
            'mobile_number' => $canSeeContacts ? $guardian->mobile_number : null,
            'sms_consent' => $guardian->sms_consent,
            'is_verified' => $guardian->is_verified,
            'is_primary' => (bool) $guardian->pivot?->getAttribute('is_primary'),
        ])->all();
    }

    /**
     * @return array<int, array{id: int, name: string}>
     */
    private function visibleSections(User $user): array
    {
        $activeSchoolYear = SchoolYear::active();

        return Section::query()
            ->with('gradeLevel')
            ->where('school_year_id', $activeSchoolYear?->id)
            ->unless($user->hasSchoolWideAccess(), fn (Builder $query) => $query->whereIn('id', $user->handledSectionIds()))
            ->get()
            ->sortBy(fn (Section $section) => [$section->gradeLevel->level, $section->name])
            ->map(fn (Section $section) => ['id' => $section->id, 'name' => $section->displayName()])
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(User $user): array
    {
        $sections = collect($this->visibleSections($user));

        if (! $user->isAdmin()) {
            $advisoryIds = $user->advisorySections()->pluck('id')->all();
            $sections = $sections->whereIn('id', $advisoryIds)->values();
        }

        return [
            'sections' => $sections,
            'statuses' => array_column(LearnerStatus::cases(), 'value'),
            'sexes' => array_column(Sex::cases(), 'value'),
        ];
    }
}
