<?php

namespace App\Enums;

enum CurrencyCode: string
{
    case USD = 'USD';
    case KHR = 'KHR';

    public function labelKm(): string
    {
        return match ($this) {
            self::USD => 'ដុល្លារ ($)',
            self::KHR => 'រៀល (៛)',
        };
    }

    public function symbol(): string
    {
        return match ($this) {
            self::USD => '$',
            self::KHR => '៛',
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
