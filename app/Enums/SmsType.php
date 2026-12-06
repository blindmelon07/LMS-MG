<?php

namespace App\Enums;

enum SmsType: string
{
    case Credential = 'credential';
    case Announcement = 'announcement';
    case AcademicUpdate = 'academic_update';
    case Suspension = 'suspension';

    public function label(): string
    {
        return match ($this) {
            self::Credential => 'Teacher Credentials',
            self::Announcement => 'School Announcement',
            self::AcademicUpdate => 'Academic Update',
            self::Suspension => 'Class Suspension',
        };
    }
}
