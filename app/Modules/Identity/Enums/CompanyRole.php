<?php

declare(strict_types=1);

namespace App\Modules\Identity\Enums;

/**
 * Rôles au sein d'une compagnie. Ils seront projetés vers des rôles
 * Spatie Permission (mode « teams ») en LOOP 02.
 */
enum CompanyRole: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case AgencyManager = 'agency_manager';
    case Cashier = 'cashier';
    case Controller = 'controller';
    case Driver = 'driver';
    case Accountant = 'accountant';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Propriétaire',
            self::Manager => 'Directeur',
            self::AgencyManager => "Chef d'agence",
            self::Cashier => 'Guichetier',
            self::Controller => 'Contrôleur',
            self::Driver => 'Chauffeur',
            self::Accountant => 'Comptable',
        };
    }

    /**
     * Rôles qu'une invitation peut attribuer (le propriétaire est fixé à la validation de la compagnie).
     *
     * @return list<self>
     */
    public static function invitable(): array
    {
        return [self::Manager, self::AgencyManager, self::Cashier, self::Controller, self::Driver, self::Accountant];
    }

    public function canInvite(): bool
    {
        return in_array($this, [self::Owner, self::Manager], true);
    }
}
