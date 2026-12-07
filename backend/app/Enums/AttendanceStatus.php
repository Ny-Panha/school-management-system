<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case PRESENT = 'PRESENT';
    case ABSENT = 'ABSENT';
    case LATE = 'LATE';
    case EXCUSED = 'EXCUSED';

    public function labelKm(): string
    {
        return match ($this) {
            self::PRESENT => 'វត្តមាន',
            self::ABSENT => 'អវត្តមាន',
            self::LATE => 'មកយឺត',
            self::EXCUSED => 'មានច្បាប់',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::PRESENT => 'success',
            self::ABSENT => 'danger',
            self::LATE => 'warning',
            self::EXCUSED => 'info',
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
