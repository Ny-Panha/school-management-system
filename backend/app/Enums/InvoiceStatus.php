<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case DRAFT = 'DRAFT';
    case UNPAID = 'UNPAID';
    case PARTIAL = 'PARTIAL';
    case PAID = 'PAID';
    case OVERDUE = 'OVERDUE';
    case CANCELLED = 'CANCELLED';

    public function labelKm(): string
    {
        return match ($this) {
            self::DRAFT => 'ព្រាង',
            self::UNPAID => 'មិនទាន់បង់',
            self::PARTIAL => 'បង់ខ្លះ',
            self::PAID => 'បានបង់រួច',
            self::OVERDUE => 'ហួសកំណត់',
            self::CANCELLED => 'បានបោះបង់',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::DRAFT => 'info',
            self::UNPAID => 'warning',
            self::PARTIAL => 'warning',
            self::PAID => 'success',
            self::OVERDUE => 'danger',
            self::CANCELLED => 'neutral',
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
