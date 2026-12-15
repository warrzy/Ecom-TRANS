<?php

declare(strict_types=1);

return [

    /*
    | Pays proposés pour les numéros de téléphone (ordre d'affichage).
    | Les numéros sont stockés au format international E.164 (+22670123456).
    */
    'phone_countries' => ['BF', 'ML', 'NE', 'BJ', 'TG', 'CI', 'SN', 'FR'],
    'default_phone_country' => env('IDENTITY_DEFAULT_PHONE_COUNTRY', 'BF'),

    'passwords' => [
        'min' => 10,
        // Vérification HaveIBeenPwned (k-anonymat) : activée en production uniquement.
        'check_compromised' => (bool) env('IDENTITY_PASSWORD_CHECK_COMPROMISED', env('APP_ENV') === 'production'),
    ],

    'login' => [
        // Tentatives par identifiant + IP, puis par IP seule (par minute).
        'max_attempts' => 5,
        'max_attempts_per_ip' => (int) env('IDENTITY_LOGIN_MAX_ATTEMPTS_PER_IP', 20),
        'decay_seconds' => 60,
    ],

    'two_factor' => [
        'issuer' => env('APP_NAME', 'TRANSPRO'),
        // Types de comptes pour lesquels la double authentification est obligatoire.
        'required_for' => array_filter(explode(',', (string) env('IDENTITY_2FA_REQUIRED_FOR', 'platform_admin,company_manager'))),
        // Fonctions de compagnie à privilèges élevés : 2FA obligatoire quel que soit le type de compte (LOOP 02).
        'required_for_roles' => array_filter(explode(',', (string) env('IDENTITY_2FA_REQUIRED_FOR_ROLES', 'owner,manager,company_admin,finance_manager'))),
        'recovery_codes' => 8,
        'max_attempts' => 5,
    ],

    'sessions' => [
        // Déconnexion automatique après inactivité (minutes).
        'idle_minutes' => (int) env('IDENTITY_SESSION_IDLE_MINUTES', 120),
        // Fréquence minimale de mise à jour de la dernière activité (secondes).
        'touch_interval' => 60,
    ],

    'codes' => [
        // Codes à usage unique envoyés par SMS/WhatsApp (vérification, réinitialisation).
        'length' => 6,
        'ttl_minutes' => 10,
        'max_attempts' => 5,
    ],

    'invitations' => [
        'ttl_days' => (int) env('IDENTITY_INVITATION_TTL_DAYS', 7),
    ],

    /*
    | Canal OTP (SMS / WhatsApp).
    | - null  : aucun envoi possible (défaut, production tant qu'aucun fournisseur n'est branché)
    | - array : mémoire (tests unitaires)
    | - file  : storage/framework/otp-outbox (développement et tests E2E uniquement)
    | - mail  : aperçu par e-mail vers Mailpit (développement uniquement)
    | Les pilotes de test sont refusés en production.
    */
    'otp' => [
        'driver' => env('IDENTITY_OTP_DRIVER', 'null'),
        'preview_address' => env('IDENTITY_OTP_PREVIEW_ADDRESS', 'sms-preview@ecomtrans.local'),
    ],

];
