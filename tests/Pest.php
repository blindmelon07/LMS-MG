<?php

use App\Models\Assessment;
use App\Models\AssessmentItem;
use App\Models\AssessmentResult;
use App\Models\Enrollment;
use App\Models\ItemResponse;
use App\Models\Learner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->use(RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

/**
 * Record a learner's result on an item-response assessment, with the given item numbers answered correctly.
 * Without a learner, a new learner is enrolled in the assessment's section.
 *
 * @param  array<int, int>  $correctItemNumbers
 */
function recordItemResult(Assessment $assessment, array $correctItemNumbers, ?Learner $learner = null): AssessmentResult
{
    $learner ??= Enrollment::factory()->create(['section_id' => $assessment->section_id])->learner;
    $score = count($correctItemNumbers);

    $result = AssessmentResult::factory()->create([
        'assessment_id' => $assessment->id,
        'learner_id' => $learner->id,
        'score' => $score,
        'percentage' => $assessment->percentageFor($score),
    ]);

    $assessment->items()->get()->each(fn (AssessmentItem $item) => ItemResponse::factory()->create([
        'assessment_result_id' => $result->id,
        'assessment_item_id' => $item->id,
        'is_correct' => in_array($item->number, $correctItemNumbers, true),
    ]));

    return $result;
}
