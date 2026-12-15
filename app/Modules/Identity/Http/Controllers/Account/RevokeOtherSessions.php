<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Account;

use App\Modules\Identity\Actions\Sessions\RevokeOtherSessions as RevokeOtherSessionsAction;
use App\Modules\Identity\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class RevokeOtherSessions
{
    public function __invoke(Request $request, RevokeOtherSessionsAction $revoke): RedirectResponse
    {
        $request->validate(['password' => ['required', 'current_password']], ['password.current_password' => 'Mot de passe incorrect.']);

        /** @var User $user */
        $user = $request->user();
        $count = $revoke->handle($request, $user);

        return back()->with('success', $count > 0 ? "{$count} autre(s) appareil(s) déconnecté(s)." : 'Aucun autre appareil n\'était connecté.');
    }
}
