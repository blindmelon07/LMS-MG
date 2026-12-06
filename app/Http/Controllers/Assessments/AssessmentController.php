<?php

namespace App\Http\Controllers\Assessments;

use App\Enums\AssessmentStatus;
use App\Enums\AssessmentType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Assessments\AssessmentRequest;
use App\Models\Assessment;
use App\Models\AssessmentItem;
use App\Models\AssessmentResult;
use App\Models\Competency;
use App\Models\LearningArea;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class AssessmentController extends Controller
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'section_id' => ['nullable', 'integer'],
            'learning_area_id' => ['nullable', 'integer'],
            'quarter' => ['nullable', 'integer', 'between:1,4'],
            'status' => ['nullable', Rule::enum(AssessmentStatus::class)],
        ]);

        $assessments = Assessment::query()
            ->with(['section.gradeLevel', 'learningArea:id,name', 'teacher:id,name'])
            ->withCount('results')
            ->withAvg('results', 'percentage')
            ->unless($user->hasSchoolWideAccess(), fn (Builder $query) => $query->where(
                fn (Builder $query) => $query->where('user_id', $user->id)->orWhereIn('section_id', $user->handledSectionIds()),
            ))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where('title', 'like', "%{$search}%"))
            ->when($filters['section_id'] ?? null, fn (Builder $query, int $id) => $query->where('section_id', $id))
            ->when($filters['learning_area_id'] ?? null, fn (Builder $query, int $id) => $query->where('learning_area_id', $id))
            ->when($filters['quarter'] ?? null, fn (Builder $query, int $quarter) => $query->where('quarter', $quarter))
            ->when($filters['status'] ?? null, fn (Builder $query, string $status) => $query->where('status', $status))
            ->latest('scheduled_on')
            ->latest('id')
            ->paginate(15)
            ->withQueryString()
            ->through(fn (Assessment $assessment) => [
                'id' => $assessment->id,
                'title' => $assessment->title,
                'type' => $assessment->type->label(),
                'section' => $assessment->section->displayName(),
                'learning_area' => $assessment->learningArea->name,
                'teacher' => $assessment->teacher->name,
                'quarter' => $assessment->quarter,
                'scheduled_on' => $assessment->scheduled_on?->toDateString(),
                'total_items' => $assessment->total_items,
                'status' => $assessment->status->value,
                'results_count' => $assessment->results_count,
                'average_percentage' => $assessment->results_avg_percentage !== null ? round((float) $assessment->results_avg_percentage, 2) : null,
            ]);

        return Inertia::render('assessments/index', [
            'assessments' => $assessments,
            'filters' => $filters,
            'sections' => $this->sectionOptions($user),
            'learningAreas' => LearningArea::query()->orderBy('name')->get(['id', 'name']),
            'canCreate' => $user->can('create', Assessment::class),
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Assessment::class);

        return Inertia::render('assessments/form', [
            'assessment' => null,
            ...$this->formOptions($request->user()),
        ]);
    }

    public function store(AssessmentRequest $request): RedirectResponse
    {
        $assessment = Assessment::query()->create([
            ...$request->validated(),
            'user_id' => $request->user()->id,
            'status' => AssessmentStatus::Draft,
        ]);

        $assessment->syncItemRows();

        Audit::record('assessment.created', $assessment, "Created assessment {$assessment->title}");

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Assessment created. Tag the items with competencies, then encode the scores.')]);

        return to_route('assessments.show', $assessment);
    }

    public function show(Request $request, Assessment $assessment): Response
    {
        Gate::authorize('view', $assessment);

        $assessment->load(['section.gradeLevel', 'learningArea', 'teacher:id,name', 'items.competency']);
        $user = $request->user();

        $results = $assessment->results()
            ->with('learner')
            ->get()
            ->sortBy(fn (AssessmentResult $result) => $result->learner->full_name)
            ->values();

        $enrolledCount = $assessment->section->enrollments()->count();

        return Inertia::render('assessments/show', [
            'assessment' => [
                'id' => $assessment->id,
                'title' => $assessment->title,
                'description' => $assessment->description,
                'type' => $assessment->type->label(),
                'section' => $assessment->section->displayName(),
                'learning_area' => $assessment->learningArea->name,
                'teacher' => $assessment->teacher->name,
                'quarter' => $assessment->quarter,
                'scheduled_on' => $assessment->scheduled_on?->toDateString(),
                'total_items' => $assessment->total_items,
                'records_item_responses' => $assessment->records_item_responses,
                'status' => $assessment->status->value,
                'items' => $assessment->items->map(fn (AssessmentItem $item) => [
                    'number' => $item->number,
                    'competency_id' => $item->competency_id,
                ]),
            ],
            'competencies' => Competency::query()
                ->where('learning_area_id', $assessment->learning_area_id)
                ->where('grade_level_id', $assessment->section->grade_level_id)
                ->orderBy('quarter')
                ->orderBy('code')
                ->get(['id', 'code', 'description', 'quarter']),
            'results' => $results->map(fn (AssessmentResult $result) => [
                'learner_id' => $result->learner_id,
                'learner' => $result->learner->full_name,
                'score' => $result->score,
                'percentage' => $result->percentage,
            ]),
            'summary' => [
                'enrolled' => $enrolledCount,
                'assessed' => $results->count(),
                'mean_score' => $results->isEmpty() ? null : round((float) $results->avg('score'), 2),
                'mps' => $results->isEmpty() ? null : round((float) $results->avg('percentage'), 2),
                'highest' => $results->max('score'),
                'lowest' => $results->min('score'),
                'untagged_items' => $assessment->items->whereNull('competency_id')->count(),
            ],
            'can' => [
                'update' => $user->can('update', $assessment),
                'close' => $user->can('close', $assessment),
                'reopen' => $user->can('reopen', $assessment),
                'delete' => $user->can('delete', $assessment),
            ],
        ]);
    }

    public function edit(Request $request, Assessment $assessment): Response
    {
        Gate::authorize('update', $assessment);

        return Inertia::render('assessments/form', [
            'assessment' => [
                ...$assessment->only(['id', 'section_id', 'learning_area_id', 'quarter', 'title', 'description', 'total_items', 'records_item_responses']),
                'type' => $assessment->type->value,
                'scheduled_on' => $assessment->scheduled_on?->toDateString(),
                'has_results' => $assessment->results()->exists(),
            ],
            ...$this->formOptions($request->user()),
        ]);
    }

    public function update(AssessmentRequest $request, Assessment $assessment): RedirectResponse
    {
        $assessment->update($request->validated());
        $assessment->syncItemRows();

        Audit::record('assessment.updated', $assessment, "Updated assessment {$assessment->title}", ['changes' => array_keys($assessment->getChanges())]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Assessment updated.')]);

        return to_route('assessments.show', $assessment);
    }

    public function destroy(Assessment $assessment): RedirectResponse
    {
        Gate::authorize('delete', $assessment);

        Audit::record('assessment.deleted', null, "Deleted assessment {$assessment->title}", ['assessment_id' => $assessment->id]);

        $assessment->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Assessment deleted.')]);

        return to_route('assessments.index');
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(User $user): array
    {
        $activeSchoolYearId = SchoolYear::active()?->id;

        $assignments = TeachingAssignment::query()
            ->with(['section.gradeLevel', 'learningArea'])
            ->whereHas('section', fn (Builder $query) => $query->where('school_year_id', $activeSchoolYearId))
            ->unless($user->isAdmin(), fn (Builder $query) => $query->where('user_id', $user->id))
            ->get()
            ->sortBy(fn (TeachingAssignment $assignment) => [$assignment->section->gradeLevel->level, $assignment->section->name, $assignment->learningArea->name])
            ->values()
            ->map(fn (TeachingAssignment $assignment) => [
                'section_id' => $assignment->section_id,
                'learning_area_id' => $assignment->learning_area_id,
                'label' => "{$assignment->section->displayName()} · {$assignment->learningArea->name}",
            ]);

        return [
            'classes' => $assignments,
            'types' => array_map(fn (AssessmentType $type) => ['value' => $type->value, 'label' => $type->label()], AssessmentType::cases()),
        ];
    }

    /**
     * @return array<int, array{id: int, name: string}>
     */
    private function sectionOptions(User $user): array
    {
        return Section::query()
            ->visibleTo($user)
            ->with('gradeLevel')
            ->get()
            ->sortBy(fn (Section $section) => [$section->gradeLevel->level, $section->name])
            ->map(fn (Section $section) => ['id' => $section->id, 'name' => $section->displayName()])
            ->values()
            ->all();
    }
}
