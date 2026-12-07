<?php

namespace App\Enums;

enum AssessmentType: string
{
    case QUIZ = 'QUIZ';
    case ASSIGNMENT = 'ASSIGNMENT';
    case MONTHLY = 'MONTHLY';
    case MIDTERM = 'MIDTERM';
    case FINAL = 'FINAL';

    public function labelKm(): string
    {
        return match ($this) {
            self::QUIZ => 'តេស្តខ្លី',
            self::ASSIGNMENT => 'កិច្ចការផ្ទះ',
            self::MONTHLY => 'ប្រឡងប្រចាំខែ',
            self::MIDTERM => 'ពាក់កណ្តាលឆមាស',
            self::FINAL => 'ប្រឡងឆមាស',
        };
    }

    public function tone(): string
    {
        return 'neutral';
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
