<?php

namespace App\Enums;

enum ResourceType: string
{
    case Module = 'module';
    case Worksheet = 'worksheet';
    case Video = 'video';
    case Presentation = 'presentation';
    case Reference = 'reference';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Module => 'Learning Module',
            self::Worksheet => 'Worksheet / Activity Sheet',
            self::Video => 'Video Lesson',
            self::Presentation => 'Presentation',
            self::Reference => 'Reference Material',
            self::Other => 'Other',
        };
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    public static function options(): array
    {
        return array_map(fn (self $type) => ['value' => $type->value, 'label' => $type->label()], self::cases());
    }
}
