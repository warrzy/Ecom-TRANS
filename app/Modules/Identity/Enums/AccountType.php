<?php

declare(strict_types=1);

namespace App\Modules\Identity\Enums;

enum AccountType: string
{
    case Traveler = 'traveler';
    case CompanyManager = 'company_manager';
    case Employee = 'employee';
    /** Administration centrale ECOM TOUCH — jamais attribuable par inscription. */
    case PlatformAdmin = 'platform_admin';

    public function label(): string
    {
        return match ($this) {
            self::Traveler => 'Voyageur',
            self::CompanyManager => 'Responsable de compagnie',
            self::Employee => 'Employé de compagnie',
            self::PlatformAdmin => 'Administration ECOM TOUCH',
        };
    }

    public function isPrivileged(): bool
    {
        return $this === self::PlatformAdmin;
    }
}
