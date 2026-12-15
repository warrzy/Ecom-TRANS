<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Auth;

use App\Modules\Identity\Actions\Auth\ResetPassword as ResetPasswordAction;
use App\Modules\Identity\Http\Requests\ResetPasswordRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

final class ResetPassword
{
    public function __invoke(ResetPasswordRequest $request, ResetPasswordAction $reset): RedirectResponse
    {
        $byCode = $request->filled('code');
        $key = 'password-reset:'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, 10)) {
            throw ValidationException::withMessages([$byCode ? 'code' : 'email' => 'Trop de tentatives. Réessayez dans quelques minutes.'])->status(429);
        }

        RateLimiter::hit($key, 600);

        $error = $byCode
            ? $reset->withCode((string) $request->input('phone'), (string) $request->input('code'), (string) $request->input('password'))
            : $reset->withToken((string) $request->input('email'), (string) $request->input('token'), (string) $request->input('password'));

        if ($error !== null) {
            throw ValidationException::withMessages([$byCode ? 'code' : 'email' => $error]);
        }

        return redirect()->route('login')->with('status', 'Votre mot de passe a été réinitialisé. Toutes vos sessions ont été fermées ; connectez-vous.');
    }
}
