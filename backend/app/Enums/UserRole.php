<?php

namespace App\Enums;

enum UserRole: string
{
    case ADMIN = 'ADMIN';
    case TEACHER = 'TEACHER';
    case STUDENT = 'STUDENT';
    case PARENT = 'PARENT';

    public function labelKm(): string
    {
        return match ($this) {
            self::ADMIN => 'អ្នកគ្រប់គ្រង',
            self::TEACHER => 'គ្រូបង្រៀន',
            self::STUDENT => 'សិស្ស',
            self::PARENT => 'អាណាព្យាបាល',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::ADMIN => 'info',
            self::TEACHER => 'info',
            self::STUDENT => 'neutral',
            self::PARENT => 'neutral',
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
