<?php

namespace App\Enums;

enum SubmissionStatus: string
{
    case PENDING = 'PENDING';
    case SUBMITTED = 'SUBMITTED';
    case LATE = 'LATE';
    case GRADED = 'GRADED';

    public function labelKm(): string
    {
        return match ($this) {
            self::PENDING => 'មិនទាន់ប្រគល់',
            self::SUBMITTED => 'បានប្រគល់',
            self::LATE => 'ប្រគល់យឺត',
            self::GRADED => 'បានដាក់ពិន្ទុ',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::PENDING => 'neutral',
            self::SUBMITTED => 'info',
            self::LATE => 'warning',
            self::GRADED => 'success',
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
