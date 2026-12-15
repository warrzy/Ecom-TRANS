<?php

declare(strict_types=1);

namespace App\Modules\Companies\Access;

use App\Modules\Identity\Enums\CompanyRole;

/**
 * Matrice par défaut des rôles système. Source unique de vérité, appliquée
 * en base par SyncAccessCatalog (migration, déploiement, `access:sync`).
 * Les rôles système ne sont jamais modifiables depuis l'interface : une
 * compagnie qui veut un autre périmètre crée un rôle personnalisé.
 */
final class RoleMatrix
{
    /**
     * @return array<string, list<string>>
     */
    public static function patterns(): array
    {
        return [
            CompanyRole::Owner->value => ['*'],
            CompanyRole::Manager->value => ['*', '!subscription.administer', '!company.administer'],
            CompanyRole::CompanyAdmin->value => ['company.*', 'members.*', 'roles.*', 'audit.*', 'support_access.*', 'settings.*', 'subscription.view', '!company.administer', '*.view'],
            CompanyRole::OperationsDirector->value => ['agencies.*', 'stations.*', 'routes.*', 'trips.*', 'boarding.*', 'fleet.*', 'maintenance.*', 'parcels.*', 'tickets.view', 'tickets.export', 'reports.*', 'members.view', 'company.view'],
            CompanyRole::FinanceManager->value => ['cash.*', 'accounting.*', 'tickets.view', 'tickets.refund', 'tickets.export', 'parcels.view', 'parcels.export', 'reports.*', 'subscription.view', 'audit.view', 'members.view', 'company.view'],
            CompanyRole::SalesManager->value => ['tickets.*', 'parcels.view', 'parcels.export', 'trips.view', 'routes.view', 'reports.*', 'members.view', 'company.view'],
            CompanyRole::HrManager->value => ['hr.*', 'members.view', 'members.create', 'members.update', 'members.export', 'roles.view', 'company.view'],
            CompanyRole::AgencyManager->value => ['agencies.view', 'stations.view', 'trips.*', 'boarding.*', 'tickets.*', 'parcels.*', 'cash.view', 'cash.validate', 'cash.export', 'reports.view', 'reports.print', 'members.view', 'company.view'],
            CompanyRole::StationManager->value => ['stations.view', 'trips.view', 'trips.update', 'trips.validate', 'boarding.*', 'tickets.view', 'tickets.print', 'parcels.view', 'parcels.validate', 'reports.view', 'members.view', 'company.view'],
            CompanyRole::FleetManager->value => ['fleet.*', 'maintenance.view', 'maintenance.create', 'trips.view', 'reports.view', 'company.view'],
            CompanyRole::MaintenanceManager->value => ['maintenance.*', 'fleet.view', 'fleet.update', 'reports.view', 'company.view'],
            CompanyRole::Accountant->value => ['accounting.*', 'cash.view', 'cash.export', 'tickets.view', 'tickets.export', 'parcels.view', 'parcels.export', 'reports.*', 'company.view'],
            CompanyRole::ParcelManager->value => ['parcels.*', 'trips.view', 'cash.view', 'cash.create', 'company.view'],
            CompanyRole::Cashier->value => ['tickets.view', 'tickets.create', 'tickets.print', 'parcels.view', 'parcels.create', 'parcels.print', 'trips.view', 'cash.view', 'cash.create', 'cash.print', 'company.view'],
            CompanyRole::CashOfficer->value => ['cash.view', 'cash.create', 'cash.validate', 'cash.print', 'tickets.view', 'tickets.refund', 'company.view'],
            CompanyRole::Controller->value => ['tickets.view', 'boarding.view', 'boarding.validate', 'trips.view', 'parcels.view', 'company.view'],
            CompanyRole::BoardingAgent->value => ['boarding.view', 'boarding.validate', 'tickets.view', 'trips.view', 'company.view'],
            CompanyRole::Driver->value => ['trips.view', 'fleet.view', 'maintenance.create', 'company.view'],
            CompanyRole::Conveyor->value => ['trips.view', 'parcels.view', 'parcels.validate', 'boarding.view', 'company.view'],
            CompanyRole::Auditor->value => ['*.view', '*.export', '!support_access.view'],
            CompanyRole::Observer->value => ['*.view', '!audit.view', '!support_access.view', '!members.view', '!roles.view'],
        ];
    }

    /**
     * @return list<string>
     */
    public static function permissionsFor(CompanyRole $role): array
    {
        return PermissionCatalog::expand(self::patterns()[$role->value]);
    }
}
