<?php

namespace App\Enums;

/**
 * Draft: being prepared; Published: results count in analytics; Closed: results locked.
 */
enum AssessmentStatus: string
{
    case Draft = 'draft';
    case Published = 'published';
    case Closed = 'closed';
}
