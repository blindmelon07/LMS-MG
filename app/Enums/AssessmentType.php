<?php

namespace App\Enums;

enum AssessmentType: string
{
    case Summative = 'summative';
    case Examination = 'examination';

    public function label(): string
    {
        return match ($this) {
            self::Summative => 'Summative Test',
            self::Examination => 'Quarterly Examination',
        };
    }
}
