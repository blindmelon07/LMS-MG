<?php

namespace App\Http\Controllers\Assessments;

use App\Http\Controllers\Controller;
use App\Models\Competency;
use App\Models\GradeLevel;
use App\Models\LearningArea;
use App\Support\Audit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class CompetencyController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'learning_area_id' => ['nullable', 'integer'],
            'grade_level_id' => ['nullable', 'integer'],
            'quarter' => ['nullable', 'integer', 'between:1,4'],
        ]);

        $competencies = Competency::query()
            ->with(['learningArea:id,name', 'gradeLevel:id,name'])
            ->withCount('assessmentItems')
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->where(
                fn (Builder $query) => $query->where('code', 'like', "%{$search}%")->orWhere('description', 'like', "%{$search}%"),
            ))
            ->when($filters['learning_area_id'] ?? null, fn (Builder $query, int $id) => $query->where('learning_area_id', $id))
            ->when($filters['grade_level_id'] ?? null, fn (Builder $query, int $id) => $query->where('grade_level_id', $id))
            ->when($filters['quarter'] ?? null, fn (Builder $query, int $quarter) => $query->where('quarter', $quarter))
            ->orderBy('learning_area_id')
            ->orderBy('grade_level_id')
            ->orderBy('quarter')
            ->orderBy('code')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('competencies/index', [
            'competencies' => $competencies,
            'filters' => $filters,
            'learningAreas' => LearningArea::query()->orderBy('name')->get(['id', 'name']),
            'gradeLevels' => GradeLevel::query()->orderBy('level')->get(['id', 'name']),
            'canManage' => $this->canManage($request),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($this->canManage($request), 403);

        $competency = Competency::query()->create($this->validated($request));

        Audit::record('competency.created', $competency, "Added competency {$competency->code}");

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Competency added.')]);

        return back();
    }

    public function update(Request $request, Competency $competency): RedirectResponse
    {
        abort_unless($this->canManage($request), 403);

        $competency->update($this->validated($request, $competency));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Competency updated.')]);

        return back();
    }

    public function destroy(Request $request, Competency $competency): RedirectResponse
    {
        abort_unless($this->canManage($request), 403);
        abort_if($competency->assessmentItems()->exists(), 422, __('This competency is used by assessment items and cannot be deleted.'));

        $competency->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Competency deleted.')]);

        return back();
    }

    /**
     * Administrators and teachers maintain the competency list; school heads view it.
     */
    private function canManage(Request $request): bool
    {
        return ! $request->user()->isSchoolHead();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Competency $competency = null): array
    {
        return $request->validate([
            'learning_area_id' => ['required', 'integer', 'exists:learning_areas,id'],
            'grade_level_id' => ['required', 'integer', 'exists:grade_levels,id'],
            'quarter' => ['required', 'integer', 'between:1,4'],
            'code' => [
                'required', 'string', 'max:50',
                Rule::unique(Competency::class)
                    ->where('learning_area_id', $request->input('learning_area_id'))
                    ->where('grade_level_id', $request->input('grade_level_id'))
                    ->ignore($competency?->id),
            ],
            'description' => ['required', 'string', 'max:1000'],
        ], [
            'code.unique' => __('This code is already used in this learning area and grade level.'),
        ]);
    }
}
