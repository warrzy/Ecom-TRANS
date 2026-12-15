<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Account;

use App\Modules\Identity\Actions\Sessions\RevokeAllSessions as RevokeAllSessionsAction;
use App\Modules\Identity\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Compromission suspectée : ferme toutes les sessions (y compris celle-ci), cookies et jetons API. */
final class RevokeAllSessions
{
    public function __invoke(Request $request, RevokeAllSessionsAction $revoke): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']], ['password.current_password' => 'Mot de passe incorrect.']);

        /** @var User $user */
        $user = $request->user();
        $revoke->handle($request, $user);

        return redirect()->route('login')->with('status', 'Toutes vos sessions ont été fermées, y compris celle-ci. Changez votre mot de passe si vous suspectez une compromission.');
    }
}
