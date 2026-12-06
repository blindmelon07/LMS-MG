<?php

use App\Models\Assessment;
use App\Models\AssessmentResult;
use App\Models\Competency;
use App\Services\Analytics\AssessmentAnalytics;

test('the summary describes the class results', function () {
    $assessment = Assessment::factory()->create(['total_items' => 10]);

    foreach ([10, 5, 8, 2] as $score) {
        AssessmentResult::factory()->create([
            'assessment_id' => $assessment->id,
            'score' => $score,
            'percentage' => $score * 10,
        ]);
    }

    $summary = app(AssessmentAnalytics::class)->summary($assessment);

    expect($summary)->toMatchArray([
        'assessed' => 4,
        'mean_score' => 6.25,
        'mps' => 62.5,
        'mastery_level' => 'Average',
        'standard_deviation' => 3.03,
        'highest' => 10.0,
        'lowest' => 2.0,
        'passed' => 2,
        'passing_rate' => 50.0,
    ])->and(array_column($summary['distribution'], 'learners', 'band'))->toMatchArray([
        '20–29' => 1,
        '50–59' => 1,
        '80–89' => 1,
        '90–100' => 1,
    ]);
});

test('item analysis computes difficulty and discrimination against the upper and lower groups', function () {
    $assessment = Assessment::factory()->withItemResponses()->create(['total_items' => 3]);

    recordItemResult($assessment, [1, 2, 3]);
    recordItemResult($assessment, [1, 3]);
    recordItemResult($assessment, [1]);
    recordItemResult($assessment, [1]);

    $items = collect(app(AssessmentAnalytics::class)->itemAnalysis($assessment))->keyBy('number');

    expect($items[1])->toMatchArray([
        'correct' => 4,
        'difficulty' => 1.0,
        'difficulty_label' => 'Very easy',
        'discrimination' => 0.0,
        'discrimination_label' => 'Poor',
        'decision' => 'Reject',
    ])->and($items[2])->toMatchArray([
        'correct' => 1,
        'difficulty' => 0.25,
        'difficulty_label' => 'Difficult',
        'discrimination' => 1.0,
        'discrimination_label' => 'Very good',
        'decision' => 'Retain',
    ])->and($items[3])->toMatchArray([
        'correct' => 2,
        'difficulty' => 0.5,
        'decision' => 'Retain',
    ]);
});

test('item analysis of a single learner judges items by difficulty alone', function () {
    $assessment = Assessment::factory()->withItemResponses()->create(['total_items' => 2]);
    recordItemResult($assessment, [1]);

    $items = app(AssessmentAnalytics::class)->itemAnalysis($assessment);

    expect($items[0]['discrimination'])->toBeNull()
        ->and($items[0]['decision'])->toBe('Revise');
});

test('competency mastery lists the weakest competencies first with the learners below the threshold', function () {
    $assessment = Assessment::factory()->withItemResponses()->create(['total_items' => 4]);
    $numbers = Competency::factory()->create(['code' => 'NUM-1']);
    $geometry = Competency::factory()->create(['code' => 'GEO-1']);
    $assessment->items()->whereIn('number', [1, 2])->update(['competency_id' => $numbers->id]);
    $assessment->items()->whereIn('number', [3, 4])->update(['competency_id' => $geometry->id]);

    recordItemResult($assessment, [1, 2, 3, 4]);
    $half = recordItemResult($assessment, [1, 3]);
    $noGeometry = recordItemResult($assessment, [1, 2]);

    $competencies = app(AssessmentAnalytics::class)->competencyMastery([$assessment->id]);

    expect($competencies)->toHaveCount(2)
        ->and($competencies[0])->toMatchArray([
            'code' => 'GEO-1',
            'items' => 2,
            'learners_assessed' => 3,
            'mastery' => 50.0,
            'mastery_level' => 'Average',
            'is_least_mastered' => true,
        ])
        ->and(array_column($competencies[0]['learners_below'], 'percentage', 'id'))->toBe([
            $noGeometry->learner_id => 0.0,
            $half->learner_id => 50.0,
        ])
        ->and($competencies[1])->toMatchArray([
            'code' => 'NUM-1',
            'mastery' => 83.33,
            'mastery_level' => 'Moving Towards Mastery',
            'is_least_mastered' => false,
        ])
        ->and(array_column($competencies[1]['learners_below'], 'id'))->toBe([$half->learner_id]);
});

test('the mastery threshold is configurable', function () {
    config(['analytics.mastery_threshold' => 50]);

    $assessment = Assessment::factory()->withItemResponses()->create(['total_items' => 2]);
    $competency = Competency::factory()->create();
    $assessment->items()->update(['competency_id' => $competency->id]);
    recordItemResult($assessment, [1]);

    $competencies = app(AssessmentAnalytics::class)->competencyMastery([$assessment->id]);

    expect($competencies[0]['is_least_mastered'])->toBeFalse()
        ->and($competencies[0]['learners_below'])->toBe([]);
});
