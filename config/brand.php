<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Identité de marque — source unique (interfaces, e-mails, PWA, documents)
|--------------------------------------------------------------------------
| Changer ici le nom ou les couleurs met à jour l'application entière.
| Les identifiants techniques (bases ecomtrans*, variables ECOMTRANS_*,
| dépôt Ecom-TRANS) ne sont pas des éléments de marque (décision D-025).
*/

return [
    'name' => env('APP_NAME', 'TRANSPRO'),
    'publisher' => 'ECOM TOUCH',
    'signature' => 'par ECOM TOUCH',
    'tagline' => 'La gestion des compagnies de transport routier en Afrique de l\'Ouest',
    'support_email' => env('BRAND_SUPPORT_EMAIL', 'support@transpro.africa'),
    'website' => env('APP_URL', 'http://localhost'),

    'colors' => [
        'night' => '#0F172A',
        'emerald' => '#059669',
        'orange' => '#F97316',
        'background' => '#F8FAFC',
        'white' => '#FFFFFF',
    ],

    'assets' => [
        'logo_light' => '/brand/transpro-logo.svg',
        'logo_dark' => '/brand/transpro-logo-dark.svg',
        'logo_compact' => '/brand/transpro-logo-compact.svg',
        'icon' => '/brand/transpro-icon.svg',
        'favicon' => '/favicon.svg',
    ],
];
