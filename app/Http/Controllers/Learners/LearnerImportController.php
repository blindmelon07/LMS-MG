<?php

namespace App\Http\Controllers\Learners;

use App\Actions\Learners\ImportLearners;
use App\Actions\Learners\LearnerCsv;
use App\Http\Controllers\Controller;
use App\Models\Learner;
use App\Models\SchoolYear;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use SplFileObject;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LearnerImportController extends Controller
{
    public function create(): Response
    {
        Gate::authorize('import', Learner::class);

        return Inertia::render('learners/import', [
            'columns' => LearnerCsv::COLUMNS,
            'requiredColumns' => LearnerCsv::REQUIRED_COLUMNS,
            'activeSchoolYear' => SchoolYear::active()?->name,
            'result' => session('importResult'),
        ]);
    }

    public function store(Request $request, ImportLearners $importLearners): RedirectResponse
    {
        Gate::authorize('import', Learner::class);

        $request->validate([
            'file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ]);

        try {
            $result = $importLearners->handle($request->file('file')->getRealPath());
        } catch (RuntimeException $exception) {
            return back()->withErrors(['file' => $exception->getMessage()]);
        }

        return back()->with('importResult', $result);
    }

    /**
     * Download an empty CSV template with the expected columns.
     */
    public function template(): StreamedResponse
    {
        Gate::authorize('import', Learner::class);

        return response()->streamDownload(function () {
            $output = new SplFileObject('php://output', 'w');
            $output->fputcsv(LearnerCsv::COLUMNS);
            $output->fputcsv(['123456789012', 'Dela Cruz', 'Juan', 'Santos', '', 'male', '2012-05-14', 'Brgy. La Medalla, Pio Duran, Albay', 'active', '7', 'Rizal', 'Maria Dela Cruz', 'Mother', '09171234567', 'yes']);
        }, 'learner-import-template.csv', ['Content-Type' => 'text/csv']);
    }
}
