<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Auth;

use App\Modules\Identity\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

final class ConfirmPassword
{
    public function __invoke(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'string']]);

        /** @var User $user */
        $user = $request->user();
        $key = 'confirm-password:'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 5) || ! Hash::check((string) $request->input('password'), $user->password)) {
            RateLimiter::hit($key, 300);

            throw ValidationException::withMessages(['password' => 'Mot de passe incorrect.']);
        }

        RateLimiter::clear($key);
        $request->session()->passwordConfirmed();

        return redirect()->intended(route('account.security'));
    }
}
