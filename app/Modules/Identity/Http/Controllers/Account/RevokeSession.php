<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Account;

use App\Modules\Identity\Actions\Sessions\RevokeSession as RevokeSessionAction;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Models\UserSession;
use App\Modules\Identity\Support\SessionTracker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class RevokeSession
{
    public function __invoke(Request $request, string $session, RevokeSessionAction $revoke, SessionTracker $tracker): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        // Recherche limitée aux sessions de l'utilisateur : 404 pour celles des autres.
        $target = UserSession::query()->where('user_id', $user->id)->whereNull('revoked_at')->findOrFail($session);

        if ($target->id === $tracker->current($request)?->id) {
            return back()->with('error', 'Utilisez « Se déconnecter » pour fermer la session en cours.');
        }

        $revoke->handle($request, $user, $target);

        return back()->with('success', 'Session révoquée.');
    }
}
