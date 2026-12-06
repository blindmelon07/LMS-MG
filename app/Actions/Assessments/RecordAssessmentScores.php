<?php

namespace App\Actions\Assessments;

use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\DB;

/**
 * Saves learner scores for an assessment. Scores are either encoded directly
 * or computed from the items each learner answered correctly.
 */
class RecordAssessmentScores
{
    /**
     * @param  array<int, array{learner_id: int, score?: float|int|string|null, absent?: bool, correct_items?: array<int, int>}>  $rows
     * @return array{saved: int, cleared: int}
     */
    public function handle(Assessment $assessment, array $rows, User $recordedBy): array
    {
        return DB::transaction(function () use ($assessment, $rows, $recordedBy) {
            $assessment->syncItemRows();
            $itemIds = $assessment->items()->pluck('id', 'number');
            $existing = $assessment->results()->get()->keyBy('learner_id');
            $summary = ['saved' => 0, 'cleared' => 0];

            foreach ($rows as $row) {
                $score = $this->scoreFor($assessment, $row);
                $result = $existing->get($row['learner_id']);

                if ($score === null) {
                    if ($result !== null) {
                        $result->delete();
                        $summary['cleared']++;
                    }

                    continue;
                }

                $result = AssessmentResult::query()->updateOrCreate(
                    ['assessment_id' => $assessment->id, 'learner_id' => $row['learner_id']],
                    ['score' => $score, 'percentage' => $assessment->percentageFor($score), 'recorded_by' => $recordedBy->id],
                );

                if ($assessment->records_item_responses) {
                    $this->syncResponses($result, $itemIds->all(), $row['correct_items'] ?? []);
                }

                $summary['saved']++;
            }

            Audit::record('assessment.scores_recorded', $assessment, "Recorded scores for {$assessment->title}", $summary, $recordedBy);

            return $summary;
        });
    }

    /**
     * @param  array{score?: float|int|string|null, absent?: bool, correct_items?: array<int, int>}  $row
     */
    private function scoreFor(Assessment $assessment, array $row): ?float
    {
        if ($assessment->records_item_responses) {
            return ($row['absent'] ?? false) ? null : (float) count($row['correct_items'] ?? []);
        }

        return isset($row['score']) && $row['score'] !== '' ? (float) $row['score'] : null;
    }

    /**
     * @param  array<int, int>  $itemIds  Item ids keyed by item number
     * @param  array<int, int>  $correctItems  Item numbers answered correctly
     */
    private function syncResponses(AssessmentResult $result, array $itemIds, array $correctItems): void
    {
        $correct = array_flip($correctItems);

        $result->itemResponses()->upsert(
            array_map(fn (int $number, int $itemId) => [
                'assessment_result_id' => $result->id,
                'assessment_item_id' => $itemId,
                'is_correct' => isset($correct[$number]),
            ], array_keys($itemIds), $itemIds),
            ['assessment_result_id', 'assessment_item_id'],
            ['is_correct'],
        );
    }
}
