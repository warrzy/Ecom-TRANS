<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Auth;

use App\Modules\Identity\Actions\Auth\CompleteTwoFactorChallenge;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class TwoFactorChallengePage
{
    public function __invoke(Request $request, CompleteTwoFactorChallenge $challenge): Response|RedirectResponse
    {
        if ($challenge->pendingUser($request) === null) {
            return redirect()->route('login')->with('status', 'Votre session de connexion a expiré. Recommencez.');
        }

        return Inertia::render('auth/TwoFactorChallenge');
    }
}
