<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LearningArea;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class LearningAreaController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/learning-areas/index', [
            'learningAreas' => LearningArea::query()->withCount('teachingAssignments')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        LearningArea::query()->create($this->validated($request));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Learning area created.')]);

        return back();
    }

    public function update(Request $request, LearningArea $learningArea): RedirectResponse
    {
        $learningArea->update($this->validated($request, $learningArea));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Learning area updated.')]);

        return back();
    }

    public function destroy(LearningArea $learningArea): RedirectResponse
    {
        abort_if($learningArea->teachingAssignments()->exists(), 422, __('This learning area is assigned to teachers and cannot be deleted.'));

        $learningArea->delete();

        Inertia::flash('toast', ['type' => 'success', 'message' => __('Learning area deleted.')]);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?LearningArea $learningArea = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100', Rule::unique(LearningArea::class)->ignore($learningArea?->id)],
            'code' => ['nullable', 'string', 'max:20', Rule::unique(LearningArea::class)->ignore($learningArea?->id)],
        ]);
    }
}
