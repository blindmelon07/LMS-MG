<?php

namespace App\Http\Controllers\Assessments;

use App\Actions\Assessments\RecordAssessmentScores;
use App\Http\Controllers\Controller;
use App\Http\Requests\Assessments\RecordScoresRequest;
use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\Learner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

class AssessmentScoreController extends Controller
{
    /**
     * Show the score encoding grid for every learner in the section.
     */
    public function edit(Assessment $assessment): Response
    {
        Gate::authorize('update', $assessment);

        $assessment->load(['section.gradeLevel', 'learningArea']);

        $results = $assessment->results()
            ->with('itemResponses.item:id,number')
            ->get()
            ->keyBy('learner_id');

        $learners = $assessment->section->learners()
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->get()
            ->map(function (Learner $learner) use ($results) {
                /** @var AssessmentResult|null $result */
                $result = $results->get($learner->id);

                return [
                    'learner_id' => $learner->id,
                    'name' => $learner->full_name,
                    'score' => $result?->score,
                    'absent' => $result === null,
                    'correct_items' => $result?->itemResponses
                        ->where('is_correct', true)
                        ->map(fn ($response) => $response->item->number)
                        ->sort()
                        ->values()
                        ->all() ?? [],
                ];
            });

        return Inertia::render('assessments/scores', [
            'assessment' => [
                'id' => $assessment->id,
                'title' => $assessment->title,
                'section' => $assessment->section->displayName(),
                'learning_area' => $assessment->learningArea->name,
                'total_items' => $assessment->total_items,
                'records_item_responses' => $assessment->records_item_responses,
            ],
            'rows' => $learners,
        ]);
    }

    public function update(RecordScoresRequest $request, Assessment $assessment, RecordAssessmentScores $recordScores): RedirectResponse
    {
        $summary = $recordScores->handle($assessment, $request->validated('scores'), $request->user());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => __('Scores saved for :count learners.', ['count' => $summary['saved']]),
        ]);

        return to_route('assessments.show', $assessment);
    }
}
