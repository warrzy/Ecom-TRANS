<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Régionalisation
    |--------------------------------------------------------------------------
    */

    'default_currency' => env('ECOMTRANS_DEFAULT_CURRENCY', 'XOF'),
    'default_country' => env('ECOMTRANS_DEFAULT_COUNTRY', 'BF'),

    /*
    |--------------------------------------------------------------------------
    | Mode démonstration
    |--------------------------------------------------------------------------
    | Active le dashboard alimenté par des données fictives. Il est forcé à
    | false en production quelle que soit la variable d'environnement.
    */

    'demo' => [
        'enabled' => (bool) env('ECOMTRANS_DEMO_ENABLED', false) && env('APP_ENV') !== 'production',
    ],

    /*
    |--------------------------------------------------------------------------
    | Feuille de route officielle
    |--------------------------------------------------------------------------
    | Source unique de vérité affichée sur /feuille-de-route et dans
    | docs/ROADMAP.md. Statuts : done | in_progress | planned | blocked.
    */

    'loops' => [
        ['id' => '00', 'title' => 'Initialisation et architecture', 'status' => 'in_progress'],
        ['id' => '01', 'title' => 'Authentification et sécurité', 'status' => 'planned'],
        ['id' => '02', 'title' => 'Multi-tenant, rôles et permissions', 'status' => 'planned'],
        ['id' => '03', 'title' => 'Super administration SaaS', 'status' => 'planned'],
        ['id' => '04', 'title' => 'Compagnies, agences et gares', 'status' => 'planned'],
        ['id' => '05', 'title' => 'Gestion du parc automobile', 'status' => 'planned'],
        ['id' => '06', 'title' => 'Chauffeurs et personnel', 'status' => 'planned'],
        ['id' => '07', 'title' => 'Lignes, escales et tarification', 'status' => 'planned'],
        ['id' => '08', 'title' => 'Planning et gestion des voyages', 'status' => 'planned'],
        ['id' => '09', 'title' => 'Plans de sièges interactifs', 'status' => 'planned'],
        ['id' => '10', 'title' => 'Réservations et disponibilités', 'status' => 'planned'],
        ['id' => '11', 'title' => 'Billetterie et guichet', 'status' => 'planned'],
        ['id' => '12', 'title' => 'Paiements et Mobile Money', 'status' => 'planned'],
        ['id' => '13', 'title' => 'Embarquement et contrôle', 'status' => 'planned'],
        ['id' => '14', 'title' => 'Colis et bagages', 'status' => 'planned'],
        ['id' => '15', 'title' => 'Gestion de caisse', 'status' => 'planned'],
        ['id' => '16', 'title' => 'Comptabilité et finances', 'status' => 'planned'],
        ['id' => '17', 'title' => 'Carburant et maintenance', 'status' => 'planned'],
        ['id' => '18', 'title' => 'GPS et géolocalisation', 'status' => 'planned'],
        ['id' => '19', 'title' => 'CRM et fidélisation', 'status' => 'planned'],
        ['id' => '20', 'title' => 'Notifications SMS, WhatsApp et e-mails', 'status' => 'planned'],
        ['id' => '21', 'title' => 'Comparateur public intercompagnies', 'status' => 'planned'],
        ['id' => '22', 'title' => 'Espace voyageur', 'status' => 'planned'],
        ['id' => '23', 'title' => 'Application chauffeur', 'status' => 'planned'],
        ['id' => '24', 'title' => 'PWA et mode hors connexion', 'status' => 'planned'],
        ['id' => '25', 'title' => 'Business Intelligence', 'status' => 'planned'],
        ['id' => '26', 'title' => 'Abonnements et monétisation', 'status' => 'planned'],
        ['id' => '27', 'title' => 'API et intégrations partenaires', 'status' => 'planned'],
        ['id' => '28', 'title' => 'Audit global et optimisation', 'status' => 'planned'],
        ['id' => '29', 'title' => 'Déploiement et production', 'status' => 'planned'],
    ],

];
