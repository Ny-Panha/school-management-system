<?php

namespace App\Enums;

enum TermCode: string
{
    case TERM_1 = 'TERM_1';
    case TERM_2 = 'TERM_2';
    case ANNUAL = 'ANNUAL';

    public function labelKm(): string
    {
        return match ($this) {
            self::TERM_1 => 'ឆមាសទី ១',
            self::TERM_2 => 'ឆមាសទី ២',
            self::ANNUAL => 'ប្រចាំឆ្នាំ',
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
