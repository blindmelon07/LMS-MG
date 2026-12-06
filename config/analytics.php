<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Mastery Threshold
    |--------------------------------------------------------------------------
    |
    | The percentage a learner or class must reach for a competency to count
    | as mastered. Competencies below it are reported as least mastered and
    | feed the intervention recommendations. DepEd uses 75% by convention.
    |
    */

    'mastery_threshold' => (float) env('MASTERY_THRESHOLD', 75),

    /*
    |--------------------------------------------------------------------------
    | Item Analysis Group Size
    |--------------------------------------------------------------------------
    |
    | The share of learners in the upper and lower groups used to compute the
    | discrimination index of an item (Kelley's 27% rule).
    |
    */

    'discrimination_group' => 0.27,

];
