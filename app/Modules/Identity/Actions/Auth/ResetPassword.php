<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions\Auth;

use App\Modules\Identity\Enums\CodePurpose;
use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\SecurityLog;
use App\Modules\Identity\Support\SessionTracker;
use App\Modules\Identity\Support\VerificationCodes;
use Illuminate\Support\Facades\Password;

/**
 * Réinitialisation (lien e-mail via le broker Laravel, ou code SMS).
 * Les jetons sont à usage unique, expirent, et toutes les sessions
 * existantes sont révoquées après succès.
 */
final class ResetPassword
{
    public function __construct(
        private readonly SessionTracker $sessions,
        private readonly SecurityLog $log,
        private readonly VerificationCodes $codes,
        private readonly AttemptLogin $login,
    ) {}

    /**
     * @return string|null message d'erreur, null en cas de succès
     */
    public function withToken(string $email, #[\SensitiveParameter] string $token, #[\SensitiveParameter] string $password): ?string
    {
        $status = Password::broker()->reset(
            ['email' => $email, 'token' => $token, 'password' => $password],
            fn (User $user) => $this->apply($user, $password),
        );

        return $status === Password::PASSWORD_RESET ? null : 'Ce lien de réinitialisation est invalide ou a expiré. Faites une nouvelle demande.';
    }

    public function withCode(string $phone, #[\SensitiveParameter] string $code, #[\SensitiveParameter] string $password): ?string
    {
        $user = $this->login->findUser($phone);

        if ($user === null || ! $this->codes->verify($user, CodePurpose::PasswordReset, $code, $user->phone)) {
            return 'Ce code est invalide ou a expiré. Faites une nouvelle demande.';
        }

        $this->apply($user, $password);

        return null;
    }

    private function apply(User $user, #[\SensitiveParameter] string $password): void
    {
        $user->forceFill(['password' => $password])->save();
        $this->sessions->revokeAll($user);
        $this->log->record(SecurityEventType::PasswordReset, $user);
    }
}
