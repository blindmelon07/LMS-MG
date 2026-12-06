<?php

namespace App\Actions\Learners;

/**
 * Column layout shared by learner CSV import and export.
 */
final class LearnerCsv
{
    /**
     * @var array<int, string>
     */
    public const array COLUMNS = [
        'lrn',
        'last_name',
        'first_name',
        'middle_name',
        'extension_name',
        'sex',
        'birthdate',
        'address',
        'status',
        'grade_level',
        'section',
        'guardian_name',
        'guardian_relationship',
        'guardian_mobile',
        'guardian_sms_consent',
    ];

    /**
     * @var array<int, string>
     */
    public const array REQUIRED_COLUMNS = ['lrn', 'last_name', 'first_name', 'sex', 'grade_level', 'section'];
}
