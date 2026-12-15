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

        if ($request->is('api', 'api/*')) {
            return response()->json([
                'message' => 'La double authentification est obligatoire pour ce compte : activez-la depuis l’espace web avant d’utiliser l’application.',
                'code' => 'two_factor_enrollment_required',
            ], 403);
        }

        return redirect()->route('account.security')->with('warning', 'La double authentification est obligatoire pour votre type de compte. Activez-la pour continuer.');
    }
}
