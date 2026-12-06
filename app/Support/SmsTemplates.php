<?php

namespace App\Support;

/**
 * SMS templates from the LILA-HUB manuscript (Section 2.6-I).
 */
final class SmsTemplates
{
    public const string SCHOOL = 'LA MEDALLA HIGH SCHOOL';

    public static function teacherCredentials(string $username, string $temporaryPassword): string
    {
        return self::SCHOOL.": Your LILA-HUB account has been created. Username: {$username}. Temporary Password: {$temporaryPassword}. Please log in and change your temporary password immediately upon your first successful login. Do not share your credentials.";
    }

    /**
     * Version of the credential message safe to persist (password redacted).
     */
    public static function redactedTeacherCredentials(string $username): string
    {
        return self::teacherCredentials($username, '[REDACTED]');
    }

    public static function schoolAnnouncement(string $announcement): string
    {
        return self::SCHOOL." ADVISORY: {$announcement}. For further information, please coordinate with the school administration. Thank you.";
    }

    public static function academicUpdate(): string
    {
        return self::SCHOOL." ADVISORY: Your child's academic progress is available for discussion with the class adviser. Kindly coordinate with the adviser for further information and appropriate learning support.";
    }

    public static function classSuspension(string $date): string
    {
        return self::SCHOOL." ADVISORY: Please be informed that classes are suspended on {$date} as officially announced by the authorized authorities. For further information, please coordinate with your child's class adviser.";
    }
}
