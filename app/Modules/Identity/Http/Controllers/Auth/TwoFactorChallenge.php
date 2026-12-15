<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Auth;

use App\Modules\Identity\Actions\Auth\CompleteTwoFactorChallenge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

final class TwoFactorChallenge
{
    public function __invoke(Request $request, CompleteTwoFactorChallenge $challenge): RedirectResponse
    {
        $request->validate([
            'code' => ['nullable', 'required_without:recovery_code', 'string', 'max:10'],
            'recovery_code' => ['nullable', 'required_without:code', 'string', 'max:20'],
        ]);

        $user = $challenge->pendingUser($request);

        if ($user === null) {
            return redirect()->route('login')->with('status', 'Votre session de connexion a expiré. Recommencez.');
        }

        $key = 'two-factor:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, (int) config('identity.two_factor.max_attempts', 5))) {
            throw ValidationException::withMessages(['code' => 'Trop de tentatives. Réessayez dans '.RateLimiter::availableIn($key).' secondes.'])->status(429);
        }

        if (! $challenge->handle($request, $user, $request->string('code')->toString(), $request->string('recovery_code')->toString())) {
            RateLimiter::hit($key, 300);
            $field = $request->filled('recovery_code') ? 'recovery_code' : 'code';

            throw ValidationException::withMessages([$field => $field === 'code' ? 'Code invalide ou expiré.' : 'Code de récupération invalide ou déjà utilisé.']);
        }

        RateLimiter::clear($key);

        return redirect()->intended(route('space'));
    }
}
