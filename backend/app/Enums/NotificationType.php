<?php

namespace App\Enums;

enum NotificationType: string
{
    case ATTENDANCE = 'ATTENDANCE';
    case GRADE = 'GRADE';
    case INVOICE = 'INVOICE';
    case PAYMENT = 'PAYMENT';
    case SCHEDULE = 'SCHEDULE';
    case ANNOUNCEMENT = 'ANNOUNCEMENT';
    case SYSTEM = 'SYSTEM';

    public function labelKm(): string
    {
        return match ($this) {
            self::ATTENDANCE => 'វត្តមាន',
            self::GRADE => 'ពិន្ទុ',
            self::INVOICE => 'វិក្កយបត្រ',
            self::PAYMENT => 'ការបង់ប្រាក់',
            self::SCHEDULE => 'កាលវិភាគ',
            self::ANNOUNCEMENT => 'សេចក្តីជូនដំណឹង',
            self::SYSTEM => 'ប្រព័ន្ធ',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::ATTENDANCE => 'warning',
            self::GRADE => 'info',
            self::INVOICE => 'warning',
            self::PAYMENT => 'success',
            self::SCHEDULE => 'info',
            self::ANNOUNCEMENT => 'info',
            self::SYSTEM => 'neutral',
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
