<?php

declare(strict_types=1);

namespace App\Modules\Core\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Content-Security-Policy à nonce, compatible Vue 3 (build sans eval) et Inertia.
 * Les scripts exigent le nonce de la requête ; les attributs style restent
 * autorisés (liaisons :style de Vue). En développement, le serveur Vite est ajouté.
 */
final class ContentSecurityPolicy
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $nonce = Vite::useCspNonce(Str::random(32));

        $response = $next($request);

        if (str_contains((string) $response->headers->get('Content-Type'), 'text/html') || $response->headers->get('Content-Type') === null) {
            $response->headers->set('Content-Security-Policy', $this->policy($nonce));
        }

        return $response;
    }

    private function policy(string $nonce): string
    {
        $dev = Vite::isRunningHot() ? $this->devServer() : null;
        $devHttp = $dev ? " {$dev}" : '';
        $devWs = $dev ? ' '.preg_replace('#^http#', 'ws', $dev) : '';

        return implode('; ', [
            "default-src 'self'",
            "script-src 'self' 'nonce-{$nonce}'{$devHttp}",
            "style-src 'self' 'unsafe-inline'{$devHttp}",
            "img-src 'self' data: blob:",
            "font-src 'self' data:",
            "connect-src 'self'{$devHttp}{$devWs}",
            "worker-src 'self'",
            "manifest-src 'self'",
            "object-src 'none'",
            "base-uri 'self'",
            "form-action 'self'",
            "frame-ancestors 'self'",
        ]);
    }

    private function devServer(): ?string
    {
        $hot = public_path('hot');

        return is_file($hot) ? rtrim((string) file_get_contents($hot)) : null;
    }
}
