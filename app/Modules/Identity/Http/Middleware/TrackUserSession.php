<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Middleware;

use App\Modules\Identity\Actions\Auth\Logout;
use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\SessionTracker;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * - refuse les sessions révoquées (depuis un autre appareil, après suspension…) ;
 * - déconnecte après une inactivité configurable (sauf « se souvenir de moi ») ;
 * - met à jour la dernière activité (au plus une fois par minute).
 */
final class TrackUserSession
{
    public function __construct(private readonly SessionTracker $sessions, private readonly Logout $logout) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $request->hasSession()) {
            return $next($request);
        }

        $session = $this->sessions->current($request) ?? $this->sessions->start($user, $request, (bool) auth('web')->viaRemember());

        if ($session->revoked_at !== null) {
            $this->logout->handle($request, null);

            return $this->toLogin($request, 'Cette session a été fermée. Reconnectez-vous.');
        }

        $idle = (int) config('identity.sessions.idle_minutes', 120);

        if (! $session->remember && $idle > 0 && $session->last_activity_at->lt(now()->subMinutes($idle))) {
            $this->logout->handle($request, SecurityEventType::SessionExpired);

            return $this->toLogin($request, 'Vous avez été déconnecté après une période d\'inactivité.');
        }

        if ($session->last_activity_at->lt(now()->subSeconds((int) config('identity.sessions.touch_interval', 60)))) {
            $session->forceFill(['last_activity_at' => now(), 'ip_address' => $request->ip()])->save();
        }

        return $next($request);
    }

    private function toLogin(Request $request, string $message): Response
    {
        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json(['message' => $message], 401);
        }

        return redirect()->route('login')->with('status', $message);
    }
}
