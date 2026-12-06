<?php

namespace App\Enums;

enum LearnerStatus: string
{
    case Active = 'active';
    case Transferred = 'transferred';
    case Dropped = 'dropped';
    case Graduated = 'graduated';
}
