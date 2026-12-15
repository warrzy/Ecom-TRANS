<?php

declare(strict_types=1);

namespace App\Modules\Core\Http\Controllers;

use Illuminate\Http\Response;

/**
 * /sw.js : service worker versionné sur le build Vite (une nouvelle version de
 * l'application déclenche la mise à jour). Jamais mis en cache HTTP.
 */
final class ServiceWorkerController
{
    public function __invoke(): Response
    {
        $manifest = public_path('build/manifest.json');
        $version = is_file($manifest) ? substr((string) hash_file('sha256', $manifest), 0, 12) : 'dev';

        return response()->view('service-worker', ['version' => $version])
            ->header('Content-Type', 'text/javascript; charset=utf-8')
            ->header('Cache-Control', 'no-cache, no-store, must-revalidate')
            ->header('Service-Worker-Allowed', '/');
    }
}
