<?php

namespace App\Enums;

enum ExamSessionStatus: string
{
    case SCHEDULED = 'SCHEDULED';
    case ONGOING = 'ONGOING';
    case COMPLETED = 'COMPLETED';
    case CANCELLED = 'CANCELLED';

    public function labelKm(): string
    {
        return match ($this) {
            self::SCHEDULED => 'បានកំណត់កាលវិភាគ',
            self::ONGOING => 'កំពុងប្រឡង',
            self::COMPLETED => 'បានបញ្ចប់',
            self::CANCELLED => 'បានបោះបង់',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::SCHEDULED => 'info',
            self::ONGOING => 'warning',
            self::COMPLETED => 'success',
            self::CANCELLED => 'neutral',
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
