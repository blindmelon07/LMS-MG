<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SchoolYear;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class SchoolYearController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/school-years/index', [
            'schoolYears' => SchoolYear::query()
                ->withCount(['sections', 'enrollments'])
                ->orderByDesc('name')
                ->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $schoolYear = SchoolYear::query()->create($this->validated($request));

        Audit::record('school_year.created', $schoolYear, "Created school year {$schoolYear->name}");

        Inertia::flash('toast', ['type' => 'success', 'message' => __('School year created.')]);

        return back();
    }

    public function update(Request $request, SchoolYear $schoolYear): RedirectResponse
    {
        $schoolYear->update($this->validated($request, $schoolYear));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('School year updated.')]);

        return back();
    }

    public function activate(SchoolYear $schoolYear): RedirectResponse
    {
        $schoolYear->activate();

        Audit::record('school_year.activated', $schoolYear, "Set {$schoolYear->name} as the active school year");

        Inertia::flash('toast', ['type' => 'success', 'message' => __(':name is now the active school year.', ['name' => $schoolYear->name])]);

        return back();
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?SchoolYear $schoolYear = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'regex:/^\d{4}-\d{4}$/', Rule::unique(SchoolYear::class)->ignore($schoolYear?->id)],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after:starts_on'],
        ], [
            'name.regex' => __('Use the format YYYY-YYYY, e.g. 2026-2027.'),
        ]);
    }
}
