<?php

declare(strict_types=1);

namespace App\Modules\Identity\Enums;

use App\Modules\Companies\Access\RoleMatrix;

/**
 * Rôles système d'une compagnie (rôles Spatie Permission globaux, attribués
 * par compagnie en mode « teams »). L'ordre des cas fixe la hiérarchie : la
 * fonction principale d'un collaborateur est son rôle système le plus élevé.
 * Les valeurs historiques (owner, manager, cashier…) sont conservées.
 */
enum CompanyRole: string
{
    case Owner = 'owner';
    case Manager = 'manager';
    case CompanyAdmin = 'company_admin';
    case OperationsDirector = 'operations_director';
    case FinanceManager = 'finance_manager';
    case SalesManager = 'sales_manager';
    case HrManager = 'hr_manager';
    case AgencyManager = 'agency_manager';
    case StationManager = 'station_manager';
    case FleetManager = 'fleet_manager';
    case MaintenanceManager = 'maintenance_manager';
    case Accountant = 'accountant';
    case ParcelManager = 'parcel_manager';
    case Cashier = 'cashier';
    case CashOfficer = 'cash_officer';
    case Controller = 'controller';
    case BoardingAgent = 'boarding_agent';
    case Driver = 'driver';
    case Conveyor = 'conveyor';
    case Auditor = 'auditor';
    case Observer = 'observer';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Propriétaire',
            self::Manager => 'Directeur général',
            self::CompanyAdmin => 'Administrateur compagnie',
            self::OperationsDirector => "Directeur d'exploitation",
            self::FinanceManager => 'Responsable financier',
            self::SalesManager => 'Responsable commercial',
            self::HrManager => 'Responsable RH',
            self::AgencyManager => "Responsable d'agence",
            self::StationManager => 'Responsable de gare',
            self::FleetManager => 'Gestionnaire de parc',
            self::MaintenanceManager => 'Responsable maintenance',
            self::Accountant => 'Comptable',
            self::ParcelManager => 'Gestionnaire de colis',
            self::Cashier => 'Guichetier',
            self::CashOfficer => 'Caissier',
            self::Controller => 'Contrôleur',
            self::BoardingAgent => "Agent d'embarquement",
            self::Driver => 'Chauffeur',
            self::Conveyor => 'Convoyeur',
            self::Auditor => 'Auditeur',
            self::Observer => 'Observateur',
        };
    }

    /** Rang hiérarchique (0 = le plus élevé). */
    public function rank(): int
    {
        return (int) array_search($this, self::cases(), true);
    }

    /**
     * Rôles qu'une invitation peut attribuer (le propriétaire est fixé à la
     * validation de la compagnie ou transmis par un propriétaire).
     *
     * @return list<self>
     */
    public static function invitable(): array
    {
        return array_values(array_filter(self::cases(), fn (self $role): bool => $role !== self::Owner));
    }

    /** Rôle hérité de la LOOP 01, conservé pour compatibilité : voir la permission members.create. */
    public function canInvite(): bool
    {
        return in_array('members.create', RoleMatrix::permissionsFor($this), true);
    }

    /**
     * @param  iterable<self|string>  $roles
     */
    public static function highest(iterable $roles): ?self
    {
        $best = null;
        foreach ($roles as $role) {
            $role = $role instanceof self ? $role : self::tryFrom($role);
            if ($role !== null && ($best === null || $role->rank() < $best->rank())) {
                $best = $role;
            }
        }

        return $best;
    }
}
