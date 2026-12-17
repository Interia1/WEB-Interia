<?php

namespace App\Enums;

enum UserRole: string
{
    case Customer = 'customer';
    case Partner = 'partner';
    case ContentManager = 'content_manager';
    case Administrator = 'administrator';

    public function label(): string
    {
        return match ($this) {
            self::Customer => 'Zákazník',
            self::Partner => 'Partner',
            self::ContentManager => 'Pracovník obsahu',
            self::Administrator => 'Administrátor',
        };
    }

    public function isInternal(): bool
    {
        return $this === self::ContentManager || $this === self::Administrator;
    }
}
