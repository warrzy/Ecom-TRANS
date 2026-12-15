<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Middleware;

use App\Modules\Identity\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cloisonnement des espaces : account.type:traveler | company_manager,employee | platform_admin
 */
final class EnsureAccountType
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next, string ...$types): Response
    {
        $user = $request->user();

        abort_unless($user instanceof User && in_array($user->account_type->value, $types, true), 403, 'Cet espace n\'est pas accessible avec votre type de compte.');

        return $next($request);
    }
}
