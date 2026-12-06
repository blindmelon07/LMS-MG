<?php

namespace App\Enums;

enum Role: string
{
    case Admin = 'admin';
    case SchoolHead = 'school_head';
    case Teacher = 'teacher';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'System Administrator',
            self::SchoolHead => 'School Head',
            self::Teacher => 'Teacher',
        };
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $role) => ['value' => $role->value, 'label' => $role->label()], self::cases());
    }
}
