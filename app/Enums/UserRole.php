<?php

namespace App\Enums;

enum UserRole: string
{
    case ADMIN = 'ADMIN';
    case DRIVER = 'DRIVER';
    case MECHANIC = 'MECHANIC';

    /**
     * @return array<int, string>
     */
    public static function values(): array
    {
        return array_map(static fn (self $role) => $role->value, self::cases());
    }

    public function isManagement(): bool
    {
        return match ($this) {
            self::ADMIN => true,
            default => false,
        };
    }
}
