<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions\TwoFactor;

use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\SecurityLog;
use App\Modules\Identity\Support\TwoFactorAuthenticator;

/**
 * Cycle de vie de la double authentification : préparation (secret non
 * confirmé + QR code), confirmation par un code, régénération des codes
 * de récupération, désactivation (après confirmation du mot de passe).
 */
final class ManageTwoFactor
{
    public function __construct(private readonly TwoFactorAuthenticator $engine, private readonly SecurityLog $log) {}

    public function prepare(User $user): void
    {
        if ($user->hasTwoFactorEnabled()) {
            return;
        }

        $user->forceFill([
            'two_factor_secret' => $this->engine->generateSecret(),
            'two_factor_confirmed_at' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_last_timestep' => null,
        ])->save();
    }

    /**
     * @return list<string>|null codes de récupération en clair (affichés une seule fois), null si le code est faux
     */
    public function confirm(User $user, string $code): ?array
    {
        $secret = $user->two_factor_secret;

        if ($secret === null || $user->hasTwoFactorEnabled() || ! $this->engine->verify($user, $secret, $code)) {
            return null;
        }

        $codes = $this->engine->generateRecoveryCodes();
        $user->forceFill(['two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => $codes['hashed']])->save();
        $this->log->record(SecurityEventType::TwoFactorEnabled, $user);

        return $codes['plain'];
    }

    /**
     * @return list<string>
     */
    public function regenerateRecoveryCodes(User $user): array
    {
        $codes = $this->engine->generateRecoveryCodes();
        $user->forceFill(['two_factor_recovery_codes' => $codes['hashed']])->save();
        $this->log->record(SecurityEventType::RecoveryCodesRegenerated, $user);

        return $codes['plain'];
    }

    public function disable(User $user): void
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_last_timestep' => null,
        ])->save();

        $this->log->record(SecurityEventType::TwoFactorDisabled, $user);
    }
}
