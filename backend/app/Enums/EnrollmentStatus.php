<?php

namespace App\Enums;

enum EnrollmentStatus: string
{
    case ACTIVE = 'ACTIVE';
    case COMPLETED = 'COMPLETED';
    case TRANSFERRED = 'TRANSFERRED';
    case DROPPED = 'DROPPED';

    public function labelKm(): string
    {
        return match ($this) {
            self::ACTIVE => 'កំពុងសិក្សា',
            self::COMPLETED => 'បញ្ចប់ការសិក្សា',
            self::TRANSFERRED => 'ផ្ទេរថ្នាក់',
            self::DROPPED => 'បោះបង់ការសិក្សា',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::ACTIVE => 'success',
            self::COMPLETED => 'info',
            self::TRANSFERRED => 'info',
            self::DROPPED => 'neutral',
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
