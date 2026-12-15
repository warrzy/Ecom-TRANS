<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Auth;

use App\Modules\Identity\Actions\Auth\AttemptLogin;
use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Http\Requests\LoginRequest;
use App\Modules\Identity\Support\SecurityLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * Les erreurs de connexion sont génériques ; le verrouillage temporaire
 * s'applique par couple identifiant + adresse IP.
 */
final class Login
{
    public function __invoke(LoginRequest $request, AttemptLogin $login, SecurityLog $log): RedirectResponse
    {
        $key = $request->throttleKey();
        $max = (int) config('identity.login.max_attempts', 5);

        if (RateLimiter::tooManyAttempts($key, $max)) {
            $log->record(SecurityEventType::LoginLockout, $login->findUser((string) $request->input('identifier')));

            throw ValidationException::withMessages([
                'identifier' => 'Trop de tentatives. Réessayez dans '.RateLimiter::availableIn($key).' secondes.',
            ])->status(429);
        }

        $result = $login->handle($request, (string) $request->input('identifier'), (string) $request->input('password'), $request->boolean('remember'));

        if ($result->outcome === 'failed') {
            RateLimiter::hit($key, (int) config('identity.login.decay_seconds', 60));

            throw ValidationException::withMessages(['identifier' => $result->message]);
        }

        RateLimiter::clear($key);

        if ($result->outcome === 'inactive') {
            if ($result->user?->status === UserStatus::Suspended) {
                return redirect()->route('account.suspended');
            }

            throw ValidationException::withMessages(['identifier' => $result->message]);
        }

        if ($result->outcome === 'two_factor') {
            return redirect()->route('two-factor.challenge');
        }

        return redirect()->intended(route('space'));
    }
}
