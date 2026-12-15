<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions\Auth;

use App\Modules\Identity\Contracts\OtpChannel;
use App\Modules\Identity\Enums\CodePurpose;
use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Support\SecurityLog;
use App\Modules\Identity\Support\VerificationCodes;
use Illuminate\Support\Facades\Password;

/**
 * Demande de réinitialisation : lien par e-mail ou code par SMS.
 * Réponse identique que le compte existe ou non (anti-énumération).
 */
final class RequestPasswordReset
{
    public const NEUTRAL_MESSAGE = 'Si un compte correspond, vous allez recevoir les instructions de réinitialisation.';

    public function __construct(
        private readonly AttemptLogin $login,
        private readonly OtpChannel $sms,
        private readonly VerificationCodes $codes,
        private readonly SecurityLog $log,
    ) {}

    /**
     * @return 'email'|'phone'
     */
    public function handle(string $identifier): string
    {
        $user = $this->login->findUser($identifier);
        $channel = str_contains($identifier, '@') ? 'email' : 'phone';

        if ($user === null || ! $user->status->canSignIn()) {
            return $channel;
        }

        if ($channel === 'email' && $user->email !== null) {
            Password::broker()->sendResetLink(['email' => $user->email]);
        } elseif ($channel === 'phone' && $user->phone !== null && $this->sms->isAvailable()) {
            $code = $this->codes->issue($user, CodePurpose::PasswordReset, $user->phone);
            $this->sms->send($user->phone, "ECOM TRANS : code de réinitialisation {$code}. Valable ".config('identity.codes.ttl_minutes').' minutes. Ne le communiquez à personne.');
        }

        $this->log->record(SecurityEventType::PasswordResetRequested, $user, ['channel' => $channel]);

        return $channel;
    }
}
