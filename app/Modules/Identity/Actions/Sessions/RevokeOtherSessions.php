<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions\Sessions;

use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\SecurityLog;
use App\Modules\Identity\Support\SessionTracker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Déconnecte tous les autres appareils. Le jeton « se souvenir de moi » est
 * renouvelé pour que les cookies des autres appareils ne reconnectent pas
 * l'utilisateur ; l'appareil courant garde le sien.
 */
final class RevokeOtherSessions
{
    public function __construct(private readonly SessionTracker $sessions, private readonly SecurityLog $log) {}

    public function handle(Request $request, User $user, bool $log = true): int
    {
        $count = $this->sessions->revokeOthers($user, $request);
        $current = $this->sessions->current($request);

        $user->setRememberToken(Str::random(60));
        $user->save();

        if ($current?->remember) {
            $old = $request->session()->getId();
            Auth::guard('web')->login($user, true);
            $this->sessions->migrate($old, $request->session()->getId());
        }

        if ($log) {
            $this->log->record(SecurityEventType::OtherSessionsRevoked, $user, ['count' => $count]);
        }

        return $count;
    }
}
