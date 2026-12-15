<?php

declare(strict_types=1);

/*
| CORS de l'API v1 : applications Capacitor (Android : https://localhost,
| iOS : capacitor://localhost) et origines explicitement autorisées.
| Authentification par jeton Bearer : aucun cookie n'est envoyé
| (supports_credentials = false), donc aucune exposition de la session web.
*/
return [
    'paths' => ['api/*'],
    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],
    'allowed_origins' => array_values(array_filter(array_map('trim', explode(',', (string) env('CORS_ALLOWED_ORIGINS', 'capacitor://localhost,https://localhost'))))),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['Accept', 'Authorization', 'Content-Type', 'X-Company', 'X-Requested-With', 'Idempotency-Key'],
    'exposed_headers' => ['Retry-After', 'X-RateLimit-Limit', 'X-RateLimit-Remaining'],
    'max_age' => 3600,
    'supports_credentials' => false,
];
