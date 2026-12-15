<?php

declare(strict_types=1);

namespace App\Modules\Identity\Enums;

enum UserStatus: string
{
    /** En attente de validation (ex. demande d'inscription de compagnie). */
    case Pending = 'pending';
    case Active = 'active';
    /** Suspendu temporairement par un administrateur. */
    case Suspended = 'suspended';
    /** Désactivé (départ, fermeture) : plus aucun accès. */
    case Disabled = 'disabled';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'En attente de validation',
            self::Active => 'Actif',
            self::Suspended => 'Suspendu',
            self::Disabled => 'Désactivé',
        };
    }

    public function canSignIn(): bool
    {
        return $this === self::Active;
    }
}
