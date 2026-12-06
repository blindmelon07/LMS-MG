<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\Section;
use App\Models\TeachingAssignment;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class TeachingAssignmentController extends Controller
{
    public function store(Request $request, Section $section): RedirectResponse
    {
        $validated = $request->validate([
            'user_id' => ['required', Rule::exists(User::class, 'id')->where('role', Role::Teacher->value)],
            'learning_area_id' => [
                'required',
                'exists:learning_areas,id',
                Rule::unique(TeachingAssignment::class)->where('section_id', $section->id),
            ],
        ], [
            'learning_area_id.unique' => __('This learning area already has an assigned teacher in this section.'),
        ]);

        $assignment = $section->teachingAssignments()->create($validated);

        Audit::record('teaching_assignment.created', $section, 'Assigned teacher to section', $validated + ['assignment_id' => $assignment->id]);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Teacher assigned.')]);

        return back();
    }

    public function destroy(TeachingAssignment $teachingAssignment): RedirectResponse
    {
        Audit::record('teaching_assignment.deleted', $teachingAssignment->section, 'Removed teacher assignment', $teachingAssignment->only(['user_id', 'learning_area_id']));

        $teachingAssignment->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Assignment removed.')]);

        return back();
    }
}
