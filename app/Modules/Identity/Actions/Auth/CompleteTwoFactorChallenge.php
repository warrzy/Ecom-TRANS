<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions\Auth;

use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\SecurityLog;
use App\Modules\Identity\Support\TwoFactorAuthenticator;
use Illuminate\Http\Request;

final class CompleteTwoFactorChallenge
{
    public const CHALLENGE_TTL_SECONDS = 600;

    public function __construct(
        private readonly TwoFactorAuthenticator $twoFactor,
        private readonly CompleteLogin $complete,
        private readonly SecurityLog $log,
    ) {}

    public function pendingUser(Request $request): ?User
    {
        $id = (int) $request->session()->get('login.id', 0);
        $at = (int) $request->session()->get('login.at', 0);

        if ($id === 0 || (int) now()->timestamp - $at > self::CHALLENGE_TTL_SECONDS) {
            return null;
        }

        return User::query()->whereKey($id)->first();
    }

    public function handle(Request $request, User $user, ?string $code, ?string $recoveryCode): bool
    {
        $secret = $user->two_factor_secret;
        $ok = false;

        if ($secret !== null && $code !== null && $code !== '') {
            $ok = $this->twoFactor->verify($user, $secret, $code);
        } elseif ($recoveryCode !== null && $recoveryCode !== '') {
            $ok = $this->twoFactor->consumeRecoveryCode($user, $recoveryCode);

            if ($ok) {
                $this->log->record(SecurityEventType::RecoveryCodeUsed, $user, ['remaining' => count($user->two_factor_recovery_codes ?? [])]);
            }
        }

        if (! $ok) {
            $this->log->record(SecurityEventType::TwoFactorChallengeFailed, $user);

            return false;
        }

        if (! $user->status->canSignIn()) {
            return false;
        }

        $this->complete->handle($request, $user, (bool) $request->session()->get('login.remember', false));

        return true;
    }
}
