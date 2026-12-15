<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions\Auth;

use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\PhoneNumbers;
use App\Modules\Identity\Support\SecurityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Connexion par e-mail ou téléphone + mot de passe.
 *
 * Anti-énumération : même message et même coût (vérification d'un hash
 * factice) que le compte existe ou non. Le statut du compte n'est révélé
 * qu'après un mot de passe correct.
 */
final class AttemptLogin
{
    public const GENERIC_ERROR = 'Ces identifiants ne correspondent à aucun compte actif.';

    public function __construct(
        private readonly PhoneNumbers $phones,
        private readonly SecurityLog $log,
        private readonly CompleteLogin $complete,
    ) {}

    public function handle(Request $request, string $identifier, #[\SensitiveParameter] string $password, bool $remember): LoginResult
    {
        $user = $this->findUser($identifier);

        // Temps constant : on vérifie toujours un hash.
        $valid = Hash::check($password, $user !== null ? $user->password : self::dummyHash());

        if ($user === null || ! $valid) {
            $this->log->record(SecurityEventType::LoginFailed, $user, ['identifier_type' => str_contains($identifier, '@') ? 'email' : 'phone']);

            return LoginResult::failed(self::GENERIC_ERROR);
        }

        if (! $user->status->canSignIn()) {
            $this->log->record(SecurityEventType::LoginBlocked, $user, ['status' => $user->status->value]);

            return LoginResult::inactive($user, match ($user->status) {
                UserStatus::Pending => 'Votre compte est en attente de validation par ECOM TOUCH. Vous serez prévenu dès son activation.',
                UserStatus::Disabled => 'Ce compte a été désactivé. Contactez votre compagnie ou le support ECOM TOUCH.',
                default => 'Ce compte est suspendu.',
            });
        }

        if ($user->hasTwoFactorEnabled()) {
            $request->session()->put(['login.id' => $user->id, 'login.remember' => $remember, 'login.at' => now()->timestamp]);

            return LoginResult::twoFactor($user);
        }

        $this->complete->handle($request, $user, $remember);

        return LoginResult::success($user);
    }

    private static ?string $dummyHash = null;

    private static function dummyHash(): string
    {
        return self::$dummyHash ??= Hash::make(Str::random(40));
    }

    public function findUser(string $identifier): ?User
    {
        $identifier = trim($identifier);

        if (str_contains($identifier, '@')) {
            return User::query()->whereRaw('LOWER(email) = ?', [Str::lower($identifier)])->first();
        }

        $phone = $this->phones->normalizeIdentifier($identifier);

        return $phone ? User::query()->where('phone', $phone)->first() : null;
    }
}
