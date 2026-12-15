<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Middleware;

use App\Modules\Identity\Actions\Auth\Logout;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Coupe immédiatement l'accès d'un compte suspendu, désactivé ou en attente. */
final class EnsureAccountIsActive
{
    public function __construct(private readonly Logout $logout) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || $user->status->canSignIn()) {
            return $next($request);
        }

        $status = $user->status;
        $user->currentAccessToken()?->delete();

        if ($request->hasSession()) {
            $this->logout->handle($request, null);
        }

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json(['message' => 'Compte inactif.', 'code' => 'account_inactive'], 403);
        }

        return $status === UserStatus::Suspended
            ? redirect()->route('account.suspended')
            : redirect()->route('login')->with('status', 'Votre compte n\'est pas actif.');
    }
}
