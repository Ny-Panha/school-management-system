<?php

namespace App\Enums;

enum UserStatus: string
{
    case ACTIVE = 'ACTIVE';
    case INACTIVE = 'INACTIVE';
    case SUSPENDED = 'SUSPENDED';

    public function labelKm(): string
    {
        return match ($this) {
            self::ACTIVE => 'សកម្ម',
            self::INACTIVE => 'អសកម្ម',
            self::SUSPENDED => 'ផ្អាកប្រើប្រាស់',
        };
    }

    public function tone(): string
    {
        return match ($this) {
            self::ACTIVE => 'success',
            self::INACTIVE => 'neutral',
            self::SUSPENDED => 'danger',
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
