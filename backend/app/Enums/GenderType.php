<?php

namespace App\Enums;

enum GenderType: string
{
    case MALE = 'MALE';
    case FEMALE = 'FEMALE';
    case OTHER = 'OTHER';

    public function labelKm(): string
    {
        return match ($this) {
            self::MALE => 'ប្រុស',
            self::FEMALE => 'ស្រី',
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
