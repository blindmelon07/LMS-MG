<?php

namespace App\Http\Controllers\Assessments;

use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\Competency;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class AssessmentItemController extends Controller
{
    /**
     * Tag each assessment item with the competency it measures.
     */
    public function update(Request $request, Assessment $assessment): RedirectResponse
    {
        Gate::authorize('update', $assessment);

        $competencyIds = Competency::query()
            ->where('learning_area_id', $assessment->learning_area_id)
            ->where('grade_level_id', $assessment->section->grade_level_id)
            ->pluck('id')
            ->all();

        $validated = $request->validate([
            'items' => ['required', 'array'],
            'items.*.number' => ['required', 'integer', 'distinct', 'between:1,'.$assessment->total_items],
            'items.*.competency_id' => ['nullable', 'integer', Rule::in($competencyIds)],
        ], [
            'items.*.competency_id.in' => __('The competency must belong to the same learning area and grade level.'),
        ]);

        DB::transaction(function () use ($assessment, $validated) {
            $assessment->syncItemRows();

            foreach ($validated['items'] as $item) {
                $assessment->items()->where('number', $item['number'])->update(['competency_id' => $item['competency_id'] ?? null]);
            }
        });

        Audit::record('assessment.items_tagged', $assessment, "Tagged items of {$assessment->title} with competencies");

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Competency tags saved.')]);

        return back();
    }
}
