<?php

namespace App\Enums;

enum AssignmentStatus: string
{
    case DRAFT = 'DRAFT';
    case PUBLISHED = 'PUBLISHED';
    case CLOSED = 'CLOSED';

    public function labelKm(): string
    {
        return match ($this) {
            self::DRAFT => 'ព្រាង',
            self::PUBLISHED => 'បានផ្សព្វផ្សាយ',
            self::CLOSED => 'បានបិទ',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::DRAFT => 'info',
            self::PUBLISHED => 'success',
            self::CLOSED => 'neutral',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
