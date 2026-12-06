<?php

namespace App\Http\Controllers\Learners;

use App\Actions\Learners\FilterLearners;
use App\Actions\Learners\LearnerCsv;
use App\Http\Controllers\Controller;
use App\Models\Learner;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use SplFileObject;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LearnerExportController extends Controller
{
    /**
     * Export the learners visible to the user (respecting the list filters) as CSV.
     */
    public function __invoke(Request $request, FilterLearners $filterLearners): StreamedResponse
    {
        $user = $request->user();
        $query = $filterLearners->query($user, $filterLearners->filters($request))
            ->with(['currentEnrollment.section.gradeLevel', 'guardians'])
            ->orderBy('last_name')
            ->orderBy('first_name');

        $canSeeContacts = $user->hasSchoolWideAccess();

        Audit::record('learner.exported', null, 'Exported learner records', ['filters' => $request->query()]);

        return response()->streamDownload(function () use ($query, $canSeeContacts) {
            $output = new SplFileObject('php://output', 'w');
            $output->fputcsv(LearnerCsv::COLUMNS);

            $query->chunk(500, function (Collection $chunk) use ($output, $canSeeContacts) {
                $chunk->each(function (Learner $learner) use ($output, $canSeeContacts) {
                    $section = $learner->currentEnrollment?->section;
                    $guardian = $learner->guardians->first();

                    $output->fputcsv([
                        $learner->lrn,
                        $learner->last_name,
                        $learner->first_name,
                        $learner->middle_name,
                        $learner->extension_name,
                        $learner->sex->value,
                        $learner->birthdate?->toDateString(),
                        $learner->address,
                        $learner->status->value,
                        $section?->gradeLevel->level,
                        $section?->name,
                        $guardian?->name,
                        $guardian?->relationship,
                        $canSeeContacts ? $guardian?->mobile_number : null,
                        $guardian?->sms_consent ? 'yes' : 'no',
                    ]);
                });
            });

        }, 'learners-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv']);
    }
}
