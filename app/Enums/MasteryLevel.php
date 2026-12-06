<?php

namespace App\Enums;

/**
 * DepEd mastery levels used to describe a mean percentage score (MPS).
 */
enum MasteryLevel: string
{
    case Mastered = 'mastered';
    case Closely = 'closely_approximating_mastery';
    case MovingTowards = 'moving_towards_mastery';
    case Average = 'average';
    case Low = 'low';
    case VeryLow = 'very_low';
    case NoMastery = 'absolutely_no_mastery';

    public static function fromPercentage(float $percentage): self
    {
        return match (true) {
            $percentage >= 96 => self::Mastered,
            $percentage >= 86 => self::Closely,
            $percentage >= 66 => self::MovingTowards,
            $percentage >= 35 => self::Average,
            $percentage >= 15 => self::Low,
            $percentage >= 5 => self::VeryLow,
            default => self::NoMastery,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Mastered => 'Mastered',
            self::Closely => 'Closely Approximating Mastery',
            self::MovingTowards => 'Moving Towards Mastery',
            self::Average => 'Average',
            self::Low => 'Low',
            self::VeryLow => 'Very Low',
            self::NoMastery => 'Absolutely No Mastery',
        };
    }
}
