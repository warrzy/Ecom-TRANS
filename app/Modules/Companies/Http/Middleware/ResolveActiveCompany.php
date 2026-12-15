<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Middleware;

use App\Modules\Companies\Support\ActiveCompany;
use App\Modules\Identity\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Détermine la compagnie active de l'utilisateur connecté à chaque requête
 * (session pour le web, en-tête X-Company pour les clients API/mobiles).
 */
final class ResolveActiveCompany
{
    public const HEADER = 'X-Company';

    public function __construct(private readonly ActiveCompany $active) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User) {
            $header = $request->header(self::HEADER);
            $this->active->resolve($user, $request->hasSession() ? $request->session() : null, is_string($header) && $header !== '' ? $header : null);
        }

        return $next($request);
    }
}
