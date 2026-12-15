<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Middleware;

use App\Modules\Companies\Support\ActiveCompany;
use App\Modules\Identity\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Refus par défaut : toute route métier exige une compagnie active valide
 * (alias « company »). La compagnie est (re)résolue ici, après
 * l'authentification de la route : c'est indispensable pour les jetons API,
 * dont l'utilisateur n'est connu qu'au niveau de la route.
 */
final class EnsureActiveCompany
{
    public function __construct(private readonly ActiveCompany $active) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User) {
            $header = $request->header(ResolveActiveCompany::HEADER);
            $this->active->resolve($user, $request->hasSession() ? $request->session() : null, is_string($header) && $header !== '' ? $header : null);
        }

        if ($this->active->current() === null) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => 'Aucune compagnie active : sélectionnez une compagnie à laquelle vous appartenez.',
                    'code' => 'company_required',
                ], 403);
            }

            return redirect()->route('companies.index')->with('warning', 'Sélectionnez une compagnie pour accéder à cet espace.');
        }

        return $next($request);
    }
}
