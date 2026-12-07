<?php

namespace App\Enums;

enum RelationshipType: string
{
    case FATHER = 'FATHER';
    case MOTHER = 'MOTHER';
    case GUARDIAN = 'GUARDIAN';
    case OTHER = 'OTHER';

    public function labelKm(): string
    {
        return match ($this) {
            self::FATHER => 'ឪពុក',
            self::MOTHER => 'ម្តាយ',
            self::GUARDIAN => 'អាណាព្យាបាល',
            self::OTHER => 'ផ្សេងៗ',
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
