<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case CASH = 'CASH';
    case BANK_TRANSFER = 'BANK_TRANSFER';
    case KHQR = 'KHQR';
    case CARD = 'CARD';
    case OTHER = 'OTHER';

    public function labelKm(): string
    {
        return match ($this) {
            self::CASH => 'សាច់ប្រាក់',
            self::BANK_TRANSFER => 'ផ្ទេរតាមធនាគារ',
            self::KHQR => 'KHQR',
            self::CARD => 'កាត',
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
