<?php

declare(strict_types=1);

namespace App\Modules\Core\Http\Api;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Erreurs de /api/* au format standard, avec un code stable exploitable par
 * les applications mobiles. Aucun détail interne n'est exposé hors débogage.
 */
final class ApiExceptionRenderer
{
    public static function render(Throwable $e, Request $request): ?JsonResponse
    {
        if (! $request->is('api', 'api/*')) {
            return null;
        }

        return match (true) {
            $e instanceof ValidationException => ApiResponse::error($e->getMessage(), 'validation_failed', 422, $e->errors()),
            $e instanceof AuthenticationException => ApiResponse::error('Authentification requise.', 'unauthenticated', 401),
            $e instanceof AuthorizationException, $e instanceof AccessDeniedHttpException => ApiResponse::error(
                $e->getMessage() !== '' && $e->getMessage() !== 'This action is unauthorized.' ? $e->getMessage() : "Vous n'avez pas la permission nécessaire pour cette action.",
                'forbidden',
                403,
            ),
            $e instanceof ModelNotFoundException, $e instanceof NotFoundHttpException => ApiResponse::error('Ressource introuvable.', 'not_found', 404),
            $e instanceof ThrottleRequestsException => ApiResponse::error('Trop de requêtes. Réessayez plus tard.', 'too_many_requests', 429),
            $e instanceof InvalidArgumentException => ApiResponse::error($e->getMessage(), 'unprocessable', 422),
            $e instanceof HttpExceptionInterface => ApiResponse::error($e->getMessage() !== '' ? $e->getMessage() : 'Erreur.', 'http_'.$e->getStatusCode(), $e->getStatusCode()),
            default => config('app.debug') ? null : ApiResponse::error('Erreur interne du serveur.', 'server_error', 500),
        };
    }
}
