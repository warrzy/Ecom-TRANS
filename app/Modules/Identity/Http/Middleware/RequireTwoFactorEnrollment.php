<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Middleware;

use App\Modules\Identity\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Comptes sensibles (configurable) : tant que la double authentification
 * n'est pas activée, seules les pages de sécurité restent accessibles.
 */
final class RequireTwoFactorEnrollment
{
    private const ALLOWED_ROUTES = ['account.security', 'account.two-factor.*', 'password.confirm', 'password.confirm.store', 'logout', 'verification.*', 'phone.verification.*'];

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->requiresTwoFactor() || $user->hasTwoFactorEnabled() || $request->routeIs(...self::ALLOWED_ROUTES)) {
            return $next($request);
        }

        return redirect()->route('account.security')->with('warning', 'La double authentification est obligatoire pour votre type de compte. Activez-la pour continuer.');
    }
}
