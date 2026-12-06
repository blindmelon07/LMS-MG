<?php

namespace App\Services\Analytics;

use App\Enums\MasteryLevel;
use App\Models\Assessment;
use App\Models\AssessmentItem;
use App\Models\AssessmentResult;
use App\Models\Competency;
use App\Models\Learner;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Computes the academic analytics of LILA-HUB from recorded assessment results:
 * class summaries, item analysis, competency mastery, and class performance.
 */
class AssessmentAnalytics
{
    public function masteryThreshold(): float
    {
        return (float) config('analytics.mastery_threshold');
    }

    /**
     * Descriptive statistics of an assessment's results.
     *
     * @return array{assessed: int, mean_score: float|null, mps: float|null, mastery_level: string|null, standard_deviation: float|null, highest: float|null, lowest: float|null, passed: int, passing_rate: float|null, distribution: array<int, array{band: string, learners: int}>}
     */
    public function summary(Assessment $assessment): array
    {
        $results = $assessment->results()->get(['score', 'percentage']);
        $scores = $results->map(fn (AssessmentResult $result): float => $result->score);
        $percentages = $results->map(fn (AssessmentResult $result): float => $result->percentage);

        $bands = array_fill(0, 10, 0);

        foreach ($percentages as $percentage) {
            $bands[min(9, (int) floor($percentage / 10))]++;
        }

        $distribution = array_map(fn (int $band, int $learners) => [
            'band' => ($band * 10).'–'.($band === 9 ? 100 : $band * 10 + 9),
            'learners' => $learners,
        ], array_keys($bands), $bands);

        if ($results->isEmpty()) {
            return [
                'assessed' => 0,
                'mean_score' => null,
                'mps' => null,
                'mastery_level' => null,
                'standard_deviation' => null,
                'highest' => null,
                'lowest' => null,
                'passed' => 0,
                'passing_rate' => null,
                'distribution' => $distribution,
            ];
        }

        $meanScore = (float) $scores->avg();
        $mps = (float) $percentages->avg();
        $variance = (float) $scores->map(fn (float $score): float => ($score - $meanScore) ** 2)->avg();
        $passed = $percentages->filter(fn (float $percentage): bool => $percentage >= $this->masteryThreshold())->count();

        return [
            'assessed' => $results->count(),
            'mean_score' => round($meanScore, 2),
            'mps' => round($mps, 2),
            'mastery_level' => MasteryLevel::fromPercentage($mps)->label(),
            'standard_deviation' => round(sqrt($variance), 2),
            'highest' => (float) $scores->max(),
            'lowest' => (float) $scores->min(),
            'passed' => $passed,
            'passing_rate' => round($passed / $results->count() * 100, 2),
            'distribution' => $distribution,
        ];
    }

    /**
     * Difficulty and discrimination index of every item, from the per-item responses.
     *
     * The difficulty index is the proportion of learners who answered the item
     * correctly. The discrimination index compares the upper and lower 27% of
     * learners ranked by score; it needs at least two learners.
     *
     * @return array<int, array{number: int, competency: string|null, correct: int, difficulty: float, difficulty_label: string, discrimination: float|null, discrimination_label: string|null, decision: string}>
     */
    public function itemAnalysis(Assessment $assessment): array
    {
        $results = $assessment->results()
            ->with('itemResponses')
            ->orderByDesc('score')
            ->orderBy('id')
            ->get()
            ->filter(fn (AssessmentResult $result): bool => $result->itemResponses->isNotEmpty())
            ->values();

        $assessed = $results->count();

        if ($assessed === 0) {
            return [];
        }

        $correctItems = $results->mapWithKeys(fn (AssessmentResult $result) => [
            $result->id => $result->itemResponses->where('is_correct', true)->pluck('assessment_item_id')->flip(),
        ]);

        $groupSize = max(1, (int) round($assessed * (float) config('analytics.discrimination_group')));
        $upperGroup = $results->take($groupSize);
        $lowerGroup = $results->reverse()->take($groupSize);

        return $assessment->items()
            ->with('competency:id,code')
            ->get()
            ->map(function (AssessmentItem $item) use ($results, $correctItems, $assessed, $groupSize, $upperGroup, $lowerGroup) {
                $countCorrect = fn (Collection $group): int => $group
                    ->filter(fn (AssessmentResult $result): bool => $correctItems[$result->id]->has($item->id))
                    ->count();

                $correct = $countCorrect($results);
                $difficulty = round($correct / $assessed, 2);
                $discrimination = $assessed >= 2
                    ? round(($countCorrect($upperGroup) - $countCorrect($lowerGroup)) / $groupSize, 2)
                    : null;

                return [
                    'number' => $item->number,
                    'competency' => $item->competency?->code,
                    'correct' => $correct,
                    'difficulty' => $difficulty,
                    'difficulty_label' => $this->difficultyLabel($difficulty),
                    'discrimination' => $discrimination,
                    'discrimination_label' => $discrimination === null ? null : $this->discriminationLabel($discrimination),
                    'decision' => $this->itemDecision($difficulty, $discrimination),
                ];
            })
            ->all();
    }

    /**
     * Mastery of each competency tagged in the given assessments, weakest first.
     *
     * Mastery is the share of correct answers on the competency's items. A
     * competency below the mastery threshold is least mastered, and each
     * learner below the threshold on it is listed.
     *
     * @param  array<int, int>  $assessmentIds
     * @return array<int, array{id: int, code: string, description: string, quarter: int, items: int, learners_assessed: int, mastery: float, mastery_level: string, is_least_mastered: bool, resources: int, learners_below: array<int, array{id: int, name: string, percentage: float}>}>
     */
    public function competencyMastery(array $assessmentIds, ?int $learnerId = null): array
    {
        $rows = DB::table('item_responses')
            ->join('assessment_items', 'assessment_items.id', '=', 'item_responses.assessment_item_id')
            ->join('assessment_results', 'assessment_results.id', '=', 'item_responses.assessment_result_id')
            ->whereIn('assessment_results.assessment_id', $assessmentIds)
            ->whereNotNull('assessment_items.competency_id')
            ->when($learnerId, fn ($query, int $learnerId) => $query->where('assessment_results.learner_id', $learnerId))
            ->groupBy('assessment_items.competency_id', 'assessment_results.learner_id')
            ->select('assessment_items.competency_id', 'assessment_results.learner_id')
            ->selectRaw('count(*) as opportunities')
            ->selectRaw('sum(case when item_responses.is_correct then 1 else 0 end) as correct')
            ->get()
            ->map(fn (object $row): array => [
                'competency_id' => (int) $row->competency_id,
                'learner_id' => (int) $row->learner_id,
                'opportunities' => (int) $row->opportunities,
                'correct' => (int) $row->correct,
            ]);

        if ($rows->isEmpty()) {
            return [];
        }

        $itemCounts = AssessmentItem::query()
            ->whereIn('assessment_id', $assessmentIds)
            ->whereNotNull('competency_id')
            ->groupBy('competency_id')
            ->selectRaw('competency_id, count(*) as aggregate')
            ->pluck('aggregate', 'competency_id');

        $competencies = Competency::query()
            ->whereKey($rows->pluck('competency_id')->unique()->all())
            ->withCount('learningResources')
            ->get()
            ->keyBy('id');
        $learners = Learner::query()->whereKey($rows->pluck('learner_id')->unique()->all())->get()->keyBy('id');
        $threshold = $this->masteryThreshold();

        return $rows
            ->groupBy('competency_id')
            ->map(function (Collection $learnerRows, int $competencyId) use ($competencies, $learners, $itemCounts, $threshold) {
                /** @var Competency $competency */
                $competency = $competencies[$competencyId];
                $mastery = round($learnerRows->sum('correct') / $learnerRows->sum('opportunities') * 100, 2);

                return [
                    'id' => $competency->id,
                    'code' => $competency->code,
                    'description' => $competency->description,
                    'quarter' => $competency->quarter,
                    'items' => (int) ($itemCounts[$competencyId] ?? 0),
                    'learners_assessed' => $learnerRows->count(),
                    'mastery' => $mastery,
                    'mastery_level' => MasteryLevel::fromPercentage($mastery)->label(),
                    'is_least_mastered' => $mastery < $threshold,
                    'resources' => (int) $competency->learning_resources_count,
                    'learners_below' => $learnerRows
                        ->map(fn (array $row): array => [
                            'id' => $row['learner_id'],
                            'name' => $learners[$row['learner_id']]->full_name,
                            'percentage' => round($row['correct'] / $row['opportunities'] * 100, 2),
                        ])
                        ->filter(fn (array $learner): bool => $learner['percentage'] < $threshold)
                        ->sortBy('percentage')
                        ->values()
                        ->all(),
                ];
            })
            ->sortBy([['mastery', 'asc'], ['code', 'asc']])
            ->values()
            ->all();
    }

    /**
     * Totals of released assessment results per section and learning area.
     *
     * @param  array<int, int>  $sectionIds
     * @return array<int, array{section_id: int, learning_area_id: int, total_percentage: float, results: int, assessments: int}>
     */
    public function classPerformance(array $sectionIds, ?int $quarter = null): array
    {
        $assessments = Assessment::query()
            ->released()
            ->whereIn('section_id', $sectionIds)
            ->when($quarter, fn ($query, int $quarter) => $query->where('quarter', $quarter))
            ->select('id');

        return AssessmentResult::query()
            ->join('assessments', 'assessments.id', '=', 'assessment_results.assessment_id')
            ->whereIn('assessment_results.assessment_id', $assessments)
            ->groupBy('assessments.section_id', 'assessments.learning_area_id')
            ->select('assessments.section_id', 'assessments.learning_area_id')
            ->selectRaw('sum(assessment_results.percentage) as total_percentage')
            ->selectRaw('count(*) as results')
            ->selectRaw('count(distinct assessments.id) as assessments')
            ->toBase()
            ->get()
            ->map(fn (object $row): array => [
                'section_id' => (int) $row->section_id,
                'learning_area_id' => (int) $row->learning_area_id,
                'total_percentage' => (float) $row->total_percentage,
                'results' => (int) $row->results,
                'assessments' => (int) $row->assessments,
            ])
            ->all();
    }

    private function difficultyLabel(float $difficulty): string
    {
        return match (true) {
            $difficulty <= 0.20 => 'Very difficult',
            $difficulty <= 0.40 => 'Difficult',
            $difficulty <= 0.60 => 'Average',
            $difficulty <= 0.80 => 'Easy',
            default => 'Very easy',
        };
    }

    private function discriminationLabel(float $discrimination): string
    {
        return match (true) {
            $discrimination >= 0.40 => 'Very good',
            $discrimination >= 0.30 => 'Good',
            $discrimination >= 0.20 => 'Fair',
            default => 'Poor',
        };
    }

    /**
     * Retain items of moderate difficulty that discriminate well, reject items
     * that do not discriminate, and revise the rest.
     */
    private function itemDecision(float $difficulty, ?float $discrimination): string
    {
        if ($discrimination !== null && $discrimination < 0.20) {
            return 'Reject';
        }

        if ($difficulty < 0.21 || $difficulty > 0.80 || ($discrimination !== null && $discrimination < 0.30)) {
            return 'Revise';
        }

        return 'Retain';
    }
}
