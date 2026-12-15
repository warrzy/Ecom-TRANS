<?php

declare(strict_types=1);

namespace App\Modules\Identity\Enums;

/**
 * Rôles de l'équipe ECOM TOUCH (administration centrale du SaaS).
 *
 * Ils ne donnent AUCUN accès aux données métier des compagnies : un membre
 * de la plateforme n'entre dans une compagnie que par un accès support
 * accordé par celle-ci, temporaire et journalisé (D-027).
 */
enum PlatformRole: string
{
    case SuperAdmin = 'super_admin';
    case PlatformAdmin = 'platform_admin';
    case Support = 'support';
    case Sales = 'sales';
    case Billing = 'billing';
    case Auditor = 'auditor';

    public function label(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Super administrateur SaaS',
            self::PlatformAdmin => 'Administrateur plateforme',
            self::Support => 'Support technique',
            self::Sales => 'Responsable commercial',
            self::Billing => 'Responsable facturation',
            self::Auditor => 'Auditeur plateforme',
        };
    }

    /**
     * Permissions de plateforme (préfixe « platform. »), vérifiées par Gate.
     *
     * @return list<string>
     */
    public function permissions(): array
    {
        $all = array_keys(self::catalog());

        return match ($this) {
            self::SuperAdmin => $all,
            self::PlatformAdmin => array_values(array_diff($all, ['platform.settings.administer', 'platform.mail.administer'])),
            self::Support => ['platform.companies.view', 'platform.users.view', 'platform.support.access', 'platform.audit.view'],
            self::Sales => ['platform.companies.view', 'platform.applications.view', 'platform.subscriptions.view', 'platform.statistics.view'],
            self::Billing => ['platform.companies.view', 'platform.subscriptions.view', 'platform.subscriptions.administer', 'platform.billing.administer', 'platform.statistics.view'],
            self::Auditor => array_values(array_filter($all, fn (string $p): bool => str_ends_with($p, '.view'))),
        };
    }

    /**
     * @return array<string, string>
     */
    public static function catalog(): array
    {
        return [
            'platform.companies.view' => 'Consulter les compagnies',
            'platform.companies.administer' => 'Suspendre ou réactiver une compagnie',
            'platform.applications.view' => "Consulter les demandes d'inscription",
            'platform.applications.validate' => "Valider ou refuser une demande d'inscription",
            'platform.users.view' => 'Consulter les comptes utilisateurs',
            'platform.users.administer' => 'Suspendre ou réactiver un compte',
            'platform.subscriptions.view' => 'Consulter les abonnements',
            'platform.subscriptions.administer' => 'Gérer les abonnements',
            'platform.billing.administer' => 'Gérer la facturation SaaS',
            'platform.mail.administer' => 'Configurer le serveur e-mail (SMTP)',
            'platform.support.access' => 'Utiliser un accès support accordé par une compagnie',
            'platform.audit.view' => "Consulter le journal d'audit de la plateforme",
            'platform.statistics.view' => 'Consulter les statistiques globales',
            'platform.settings.administer' => 'Configurer la plateforme',
        ];
    }
}
