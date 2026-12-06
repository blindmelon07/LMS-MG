<?php

namespace App\Http\Controllers\Analytics;

use App\Enums\MasteryLevel;
use App\Http\Controllers\Controller;
use App\Models\AssessmentResult;
use App\Models\Enrollment;
use App\Models\Learner;
use App\Services\Analytics\AssessmentAnalytics;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * A learner's performance in the released assessments of one school year.
 */
class LearnerReportController extends Controller
{
    public function __invoke(Request $request, Learner $learner, AssessmentAnalytics $analytics): Response
    {
        Gate::authorize('view', $learner);

        $learner->load(['enrollments' => fn ($query) => $query->with(['schoolYear', 'section.gradeLevel'])->latest('id')]);

        $schoolYearId = $request->validate([
            'school_year_id' => ['nullable', 'integer', Rule::in($learner->enrollments->pluck('school_year_id')->all())],
        ])['school_year_id'] ?? $learner->enrollments->first()?->school_year_id;

        $enrollment = $learner->enrollments->firstWhere('school_year_id', $schoolYearId);

        $results = $enrollment === null ? collect() : AssessmentResult::query()
            ->where('learner_id', $learner->id)
            ->whereHas('assessment', fn ($query) => $query->released()->where('section_id', $enrollment->section_id))
            ->with('assessment.learningArea')
            ->get()
            ->sortBy(fn (AssessmentResult $result) => [$result->assessment->scheduled_on?->toDateString(), $result->assessment_id])
            ->values();

        $itemResponseAssessmentIds = $results
            ->filter(fn (AssessmentResult $result) => $result->assessment->records_item_responses)
            ->pluck('assessment_id')
            ->all();

        return Inertia::render('analytics/learner-report', [
            'learner' => [
                'id' => $learner->id,
                'lrn' => $learner->lrn,
                'full_name' => $learner->full_name,
                'section' => $enrollment?->section->displayName(),
            ],
            'schoolYears' => $learner->enrollments->map(fn (Enrollment $enrollment) => [
                'id' => $enrollment->school_year_id,
                'name' => $enrollment->schoolYear->name,
            ])->values(),
            'schoolYearId' => $schoolYearId,
            'threshold' => $analytics->masteryThreshold(),
            'results' => $results->map(fn (AssessmentResult $result) => [
                'id' => $result->id,
                'assessment_id' => $result->assessment_id,
                'title' => $result->assessment->title,
                'learning_area' => $result->assessment->learningArea->name,
                'quarter' => $result->assessment->quarter,
                'scheduled_on' => $result->assessment->scheduled_on?->toDateString(),
                'score' => $result->score,
                'total_items' => $result->assessment->total_items,
                'percentage' => $result->percentage,
                'mastery_level' => MasteryLevel::fromPercentage($result->percentage)->label(),
            ]),
            'learningAreas' => $this->learningAreaSummary($results),
            'competencies' => $itemResponseAssessmentIds === [] ? [] : $analytics->competencyMastery($itemResponseAssessmentIds, $learner->id),
        ]);
    }

    /**
     * Average percentage per learning area, per quarter and overall.
     *
     * @param  Collection<int, AssessmentResult>  $results
     * @return array<int, array{name: string, quarters: array<int, float|null>, average: float, mastery_level: string}>
     */
    private function learningAreaSummary(Collection $results): array
    {
        return $results
            ->groupBy(fn (AssessmentResult $result) => $result->assessment->learningArea->name)
            ->map(function (Collection $areaResults, string $name) {
                $average = round((float) $areaResults->avg('percentage'), 2);

                return [
                    'name' => $name,
                    'quarters' => collect(range(1, 4))->mapWithKeys(function (int $quarter) use ($areaResults) {
                        $quarterResults = $areaResults->filter(fn (AssessmentResult $result) => $result->assessment->quarter === $quarter);

                        return [$quarter => $quarterResults->isEmpty() ? null : round((float) $quarterResults->avg('percentage'), 2)];
                    })->all(),
                    'average' => $average,
                    'mastery_level' => MasteryLevel::fromPercentage($average)->label(),
                ];
            })
            ->sortKeys()
            ->values()
            ->all();
    }
}
