<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions\Sessions;

use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Models\UserSession;
use App\Modules\Identity\Support\SecurityLog;
use App\Modules\Identity\Support\SessionTracker;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

final class RevokeSession
{
    public function __construct(private readonly SessionTracker $sessions, private readonly SecurityLog $log) {}

    public function handle(Request $request, User $user, UserSession $session): void
    {
        $this->sessions->revoke($session);

        // Une session « se souvenir de moi » révoquée ne doit pas se reconnecter par cookie.
        if ($session->remember) {
            $current = $this->sessions->current($request);
            $user->setRememberToken(Str::random(60));
            $user->save();

            if ($current?->remember) {
                $old = $request->session()->getId();
                Auth::guard('web')->login($user, true);
                $this->sessions->migrate($old, $request->session()->getId());
            }
        }

        $this->log->record(SecurityEventType::SessionRevoked, $user, ['session' => $session->id, 'browser' => $session->browser, 'platform' => $session->platform]);
    }
}
