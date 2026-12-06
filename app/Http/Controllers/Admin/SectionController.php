<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SectionRequest;
use App\Models\GradeLevel;
use App\Models\LearningArea;
use App\Models\SchoolYear;
use App\Models\Section;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SectionController extends Controller
{
    public function index(Request $request): Response
    {
        $schoolYearId = (int) ($request->integer('school_year_id') ?: SchoolYear::active()?->id);

        return Inertia::render('admin/sections/index', [
            'sections' => Section::query()
                ->where('school_year_id', $schoolYearId)
                ->with(['gradeLevel:id,name,level', 'adviser:id,name'])
                ->withCount(['enrollments', 'teachingAssignments'])
                ->get()
                ->sortBy(fn (Section $section) => [$section->gradeLevel->level, $section->name])
                ->values(),
            'schoolYearId' => $schoolYearId ?: null,
            ...$this->formOptions(),
        ]);
    }

    public function show(Section $section): Response
    {
        $section->load(['gradeLevel', 'schoolYear', 'adviser:id,name', 'teachingAssignments.teacher:id,name', 'teachingAssignments.learningArea:id,name']);

        return Inertia::render('admin/sections/show', [
            'section' => [
                'id' => $section->id,
                'name' => $section->name,
                'display_name' => $section->displayName(),
                'school_year' => $section->schoolYear->name,
                'adviser' => $section->adviser?->name,
                'teaching_assignments' => $section->teachingAssignments
                    ->sortBy('learningArea.name')
                    ->values()
                    ->map(fn (TeachingAssignment $assignment) => [
                        'id' => $assignment->id,
                        'learning_area' => $assignment->learningArea->name,
                        'teacher' => $assignment->teacher->name,
                    ]),
                'learners' => $section->learners()
                    ->orderBy('last_name')
                    ->orderBy('first_name')
                    ->get(['learners.id', 'lrn', 'last_name', 'first_name', 'middle_name', 'extension_name', 'sex', 'status']),
            ],
            'teachers' => $this->formOptions()['teachers'],
            'learningAreas' => LearningArea::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function store(SectionRequest $request): RedirectResponse
    {
        $section = Section::query()->create($request->validated());

        Audit::record('section.created', $section, "Created section {$section->name}");

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Section created.')]);

        return back();
    }

    public function update(SectionRequest $request, Section $section): RedirectResponse
    {
        $section->update($request->validated());

        Audit::record('section.updated', $section, "Updated section {$section->name}", ['changes' => array_keys($section->getChanges())]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Section updated.')]);

        return back();
    }

    public function destroy(Section $section): RedirectResponse
    {
        abort_if($section->enrollments()->exists(), 422, __('Remove the enrolled learners before deleting this section.'));

        Audit::record('section.deleted', null, "Deleted section {$section->name}", ['section_id' => $section->id]);

        $section->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Section deleted.')]);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function formOptions(): array
    {
        return [
            'schoolYears' => SchoolYear::query()->orderByDesc('name')->get(['id', 'name', 'is_active']),
            'gradeLevels' => GradeLevel::query()->orderBy('level')->get(['id', 'name']),
            'teachers' => User::query()
                ->where('role', Role::Teacher)
                ->where('is_active', true)
                ->orderBy('name')
                ->get(['id', 'name']),
        ];
    }
}
