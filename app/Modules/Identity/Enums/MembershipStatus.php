<?php

declare(strict_types=1);

namespace App\Modules\Identity\Enums;

enum MembershipStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
    case Revoked = 'revoked';

    public function label(): string
    {
        return match ($this) {
            self::Active => 'Actif',
            self::Suspended => 'Suspendu',
            self::Revoked => 'Révoqué',
        };
    }
}
