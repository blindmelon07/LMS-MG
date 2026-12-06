<?php

namespace App\Http\Controllers\Assessments;

use App\Enums\MasteryLevel;
use App\Http\Controllers\Controller;
use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Services\Analytics\AssessmentAnalytics;
use App\Support\Audit;
use App\Support\CsvDownload;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AssessmentAnalysisController extends Controller
{
    public function __construct(private AssessmentAnalytics $analytics) {}

    public function show(Assessment $assessment): Response
    {
        Gate::authorize('view', $assessment);

        $assessment->load(['section.gradeLevel', 'learningArea', 'teacher:id,name']);

        return Inertia::render('assessments/analysis', [
            'assessment' => [
                'id' => $assessment->id,
                'title' => $assessment->title,
                'type' => $assessment->type->label(),
                'section' => $assessment->section->displayName(),
                'learning_area' => $assessment->learningArea->name,
                'teacher' => $assessment->teacher->name,
                'quarter' => $assessment->quarter,
                'scheduled_on' => $assessment->scheduled_on?->toDateString(),
                'total_items' => $assessment->total_items,
                'records_item_responses' => $assessment->records_item_responses,
                'status' => $assessment->status->value,
            ],
            'threshold' => $this->analytics->masteryThreshold(),
            'summary' => $this->analytics->summary($assessment),
            'results' => $this->results($assessment),
            'items' => $assessment->records_item_responses ? $this->analytics->itemAnalysis($assessment) : [],
            'competencies' => $assessment->records_item_responses ? $this->analytics->competencyMastery([$assessment->id]) : [],
        ]);
    }

    public function export(Request $request, Assessment $assessment): StreamedResponse
    {
        Gate::authorize('view', $assessment);

        $report = $request->validate([
            'report' => ['required', Rule::in(['results', 'items', 'competencies'])],
        ])['report'];

        Audit::record('report.exported', $assessment, "Exported the {$report} report of {$assessment->title}");

        $filename = Str::slug($assessment->title)."-{$report}.csv";

        return match ($report) {
            'results' => CsvDownload::make($filename, ['Learner', 'LRN', 'Score', 'Total Items', 'Percentage', 'Mastery Level', 'Remark'], array_map(
                fn (array $result) => [$result['learner'], $result['lrn'], $result['score'], $assessment->total_items, $result['percentage'], $result['mastery_level'], $result['passed'] ? 'Met threshold' : 'Below threshold'],
                $this->results($assessment),
            )),
            'items' => CsvDownload::make($filename, ['Item', 'Competency', 'Correct', 'Difficulty Index', 'Difficulty', 'Discrimination Index', 'Discrimination', 'Decision'], array_map(
                fn (array $item) => [$item['number'], $item['competency'], $item['correct'], $item['difficulty'], $item['difficulty_label'], $item['discrimination'], $item['discrimination_label'], $item['decision']],
                $this->analytics->itemAnalysis($assessment),
            )),
            default => CsvDownload::make($filename, ['Code', 'Competency', 'Items', 'Learners Assessed', 'Mastery (%)', 'Mastery Level', 'Least Mastered', 'Learners Below Threshold'], array_map(
                fn (array $competency) => [$competency['code'], $competency['description'], $competency['items'], $competency['learners_assessed'], $competency['mastery'], $competency['mastery_level'], $competency['is_least_mastered'] ? 'Yes' : 'No', implode('; ', array_column($competency['learners_below'], 'name'))],
                $this->analytics->competencyMastery([$assessment->id]),
            )),
        };
    }

    /**
     * @return array<int, array{learner_id: int, learner: string, lrn: string, score: float, percentage: float, mastery_level: string, passed: bool}>
     */
    private function results(Assessment $assessment): array
    {
        $threshold = $this->analytics->masteryThreshold();

        return $assessment->results()
            ->with('learner')
            ->get()
            ->sortBy(fn (AssessmentResult $result) => $result->learner->full_name)
            ->map(fn (AssessmentResult $result) => [
                'learner_id' => $result->learner_id,
                'learner' => $result->learner->full_name,
                'lrn' => $result->learner->lrn,
                'score' => $result->score,
                'percentage' => $result->percentage,
                'mastery_level' => MasteryLevel::fromPercentage($result->percentage)->label(),
                'passed' => $result->percentage >= $threshold,
            ])
            ->values()
            ->all();
    }
}
