<?php

declare(strict_types=1);

namespace App\Modules\Identity\Support;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Models\UserSession;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

/**
 * Suivi des sessions par appareil, indépendant du pilote de session.
 * La révocation détruit la session dans le stockage (Redis, base…) et
 * marque l'enregistrement ; le middleware TrackUserSession refuse ensuite
 * toute requête portée par une session révoquée.
 */
final class SessionTracker
{
    public function start(User $user, Request $request, bool $remember): UserSession
    {
        $ua = $request->userAgent();

        return UserSession::query()->create([
            'user_id' => $user->id,
            'session_hash' => UserSession::hashOf($request->session()->getId()),
            'ip_address' => $request->ip(),
            'user_agent' => Str::limit((string) $ua, 500, ''),
            ...UserAgent::parse($ua),
            'remember' => $remember,
            'last_activity_at' => now(),
        ]);
    }

    public function current(Request $request): ?UserSession
    {
        if (! $request->hasSession()) {
            return null;
        }

        return UserSession::query()->where('session_hash', UserSession::hashOf($request->session()->getId()))->first();
    }

    public function revoke(UserSession $session): void
    {
        if ($session->revoked_at === null) {
            $session->forceFill(['revoked_at' => now()])->save();
        }

        // Le hash ne permet pas de retrouver l'identifiant : la session stockée
        // est invalidée au prochain passage par TrackUserSession.
    }

    public function revokeOthers(User $user, Request $request): int
    {
        $current = $this->current($request);

        $query = UserSession::query()->where('user_id', $user->id)->whereNull('revoked_at');

        if ($current !== null) {
            $query->whereKeyNot($current->id);
        }

        return $query->update(['revoked_at' => now()]);
    }

    public function revokeAll(User $user): int
    {
        // Invalide aussi les cookies « se souvenir de moi » et les jetons API.
        $user->setRememberToken(Str::random(60));
        $user->save();
        $user->tokens()->delete();

        return UserSession::query()->where('user_id', $user->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
    }

    /**
     * Ré-associe l'enregistrement après régénération de l'identifiant de session.
     */
    public function migrate(string $oldSessionId, string $newSessionId): void
    {
        UserSession::query()
            ->where('session_hash', UserSession::hashOf($oldSessionId))
            ->update(['session_hash' => UserSession::hashOf($newSessionId)]);
    }

    public static function currentId(): string
    {
        return Session::getId();
    }
}
