<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case COMPLETED = 'COMPLETED';
    case PENDING = 'PENDING';
    case VOIDED = 'VOIDED';
    case REFUNDED = 'REFUNDED';

    public function labelKm(): string
    {
        return match ($this) {
            self::COMPLETED => 'ជោគជ័យ',
            self::PENDING => 'កំពុងរង់ចាំ',
            self::VOIDED => 'បានមោឃៈ',
            self::REFUNDED => 'បានសងប្រាក់វិញ',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::COMPLETED => 'success',
            self::PENDING => 'warning',
            self::VOIDED => 'danger',
            self::REFUNDED => 'info',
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
