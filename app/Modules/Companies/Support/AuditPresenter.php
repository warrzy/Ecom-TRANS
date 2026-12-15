<?php

declare(strict_types=1);

namespace App\Modules\Companies\Support;

use App\Modules\Audit\Models\AuditLog;

/** Libellés français des événements du journal d'audit. */
final class AuditPresenter
{
    public const LABELS = [
        'company.switched' => 'Changement de compagnie active',
        'company.approved' => 'Compagnie validée',
        'company.rejected' => "Demande d'inscription refusée",
        'member.joined' => 'Arrivée dans la compagnie',
        'member.roles_changed' => 'Rôles modifiés',
        'member.suspended' => 'Collaborateur suspendu',
        'member.reactivated' => 'Collaborateur réactivé',
        'member.revoked' => 'Accès révoqué',
        'invitation.created' => 'Invitation envoyée',
        'invitation.resent' => 'Invitation relancée',
        'invitation.revoked' => 'Invitation annulée',
        'role.created' => 'Rôle personnalisé créé',
        'role.updated' => 'Rôle personnalisé modifié',
        'role.deleted' => 'Rôle personnalisé supprimé',
        'support_access.granted' => 'Accès support accordé',
        'support_access.revoked' => 'Accès support retiré',
        'support_access.expired' => 'Accès support expiré',
        'platform.mail_settings_updated' => 'Configuration e-mail modifiée',
        'platform.mail_settings_reset' => 'Configuration e-mail rétablie',
        'platform.mail_test_sent' => 'E-mail de test envoyé',
        'platform.mail_test_failed' => 'Échec de l’e-mail de test',
    ];

    /**
     * @return array<string, mixed>
     */
    public static function present(AuditLog $log): array
    {
        return [
            'id' => $log->uuid,
            'action' => $log->action,
            'label' => self::LABELS[$log->action] ?? $log->action,
            'actor' => $log->actor !== null ? $log->actor->full_name : 'Système',
            'properties' => $log->properties ?? [],
            'ip_address' => $log->ip_address,
            'created_at' => $log->created_at->toIso8601String(),
        ];
    }
}
