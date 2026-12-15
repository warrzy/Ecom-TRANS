<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Middleware;

use App\Modules\Identity\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Espace /super-admin : réservé aux comptes ECOM TOUCH dotés d'un rôle de plateforme. */
final class EnsurePlatformAccess
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->platformRole() !== null, 403, "L'administration de la plateforme est réservée à l'équipe ECOM TOUCH.");

        return $next($request);
    }
}
