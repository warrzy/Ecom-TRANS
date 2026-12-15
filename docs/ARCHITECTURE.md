# Architecture

## Vue d'ensemble

Monolithe modulaire multi-tenant : un seul déploiement Laravel, découpé en modules métier sous `app/Modules`, avec un frontend Vue 3 rendu via Inertia (pas d'API séparée pour l'interface) et une API REST versionnée (`/api/v1`) pour les intégrations et applications mobiles.

```
Navigateur ──Inertia──▶ Laravel (web) ──▶ Modules ──▶ PostgreSQL
Partenaires ─REST /api/v1─▶ Laravel (api)        └──▶ Redis (cache, sessions, files, verrous)
                                Horizon (jobs) ◀──┘   Scheduler (tâches planifiées)
```

## Modules (`app/Modules`)

33 dossiers : Core, Identity, Tenancy, Subscriptions, Companies, Agencies, Stations, Fleet, Drivers, HumanResources, Routes, Scheduling, Trips, SeatMaps, Reservations, Ticketing, Boarding, Payments, CashManagement, Accounting, Parcels, Luggage, Maintenance, Fuel, Tracking, Customers, Loyalty, Marketing, Notifications, Marketplace, Reporting, Audit, Integrations.

Chaque dossier contient un `README.md` (périmètre, loop). **Actifs** : Core, Tenancy, Companies, Reporting (LOOP 00), Identity (LOOP 01). Les autres sont planifiés, sans code.

### Découverte

`bootstrap/providers.php` enregistre `Core\CoreServiceProvider`, qui interroge `Core\Support\ModuleRegistry` et enregistre chaque `<Module>ServiceProvider` trouvé. La classe de base `Core\Support\ModuleServiceProvider` charge par convention :

- `Routes/web.php` (groupe `web`)
- `Routes/api.php` (groupe `api`, préfixe `/api/v1`, noms `api.v1.*`)
- `Database/Migrations`

### Structure type d'un module

```
app/Modules/Ticketing/
  TicketingServiceProvider.php
  Actions/            logique métier (une classe = un cas d'usage, transactions)
  Models/             Eloquent (BelongsToTenant si tenant-owned)
  Enums/
  Events/ Listeners/  événements métier
  Http/Controllers/   finaux, invocables, légers
  Http/Requests/      validation serveur
  Policies/           autorisation
  Database/Migrations/ Database/Factories/
  Routes/web.php Routes/api.php
  README.md
```

## Multi-tenant (socle LOOP 00, complété en LOOP 02)

- Tenant = `Companies\Models\Company` (table `companies`).
- `Tenancy\Support\TenantContext` (binding _scoped_ : réinitialisé à chaque requête/job) : `set()`, `runAs()`, `runAsLandlord()`, `key()` (cache), `storagePath()` (fichiers).
- `Tenancy\Concerns\BelongsToTenant` : scope global `TenantScope` sur `company_id`, remplissage automatique à la création, refus de création pour un autre tenant ou sans tenant, refus du transfert de tenant.
- **Sécurisé par défaut** : sans tenant actif (et hors mode landlord), toute requête sur un modèle tenant ne renvoie aucune ligne.
- À compléter en LOOP 02 : résolution du tenant par middleware, jobs (sérialisation du tenant), notifications, exports, Spatie Permission en mode _teams_.

## Frontend (`resources/js`)

- `app.ts` : Inertia v3, pages chargées à la demande depuis `pages/**`.
- `layouts/AppLayout.vue` : sidebar rétractable, navigation mobile, barre supérieure, fil d'Ariane, recherche ⌘K, notifications, thème, bandeau et sélecteurs du mode démo.
- `components/ui` : primitives façon shadcn-vue (Button, Card, Badge, Input, NativeSelect, Skeleton, EmptyState, ConfirmDialog, Kbd) sur reka-ui.
- `components/charts` : graphiques SVG maison (AreaChart, BarList, RadialGauge), sans dépendance.
- `lib/` : `format.ts` (FCFA, dates fr), `chart.ts`, `navigation.ts`, `departures.ts`.
- Pinia non installé (pas d'état global complexe à ce stade ; composables partagés suffisants).

## Données de démonstration

`Reporting\Demo\DemoDataset` génère des données déterministes (même compagnie + agence + jour ⇒ mêmes chiffres) ; KPI, graphiques et tableaux dérivent des mêmes départs. Route `/dashboard` protégée par `EnsureDemoModeEnabled` (404 si désactivé ; toujours désactivé en production). Remplacé par des données réelles en LOOP 25.

## Espaces et contrôle d'accès (LOOP 01)

| Espace                                | Chemins                                                                                                                       | Protection                                                                                      |
| ------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------- |
| Public                                | `/`, `/feuille-de-route`                                                                                                      | aucune                                                                                          |
| Démonstration                         | `/demo`                                                                                                                       | `EnsureDemoModeEnabled` (404 hors mode démo, jamais en production) ; aucune donnée privée       |
| Invités                               | `/connexion`, `/inscription`, `/inscription/compagnie`, `/mot-de-passe/*`, `/double-authentification`, `/invitations/{jeton}` | `guest` + limitation de débit                                                                   |
| Privé                                 | `/espace`, `/compte/profil`, `/compte/securite`, `/compte/sessions`                                                           | `auth`, compte actif, session suivie, 2FA obligatoire selon le type de compte                   |
| Voyageur / compagnie / administration | à venir (LOOP 22, 04, 03)                                                                                                     | `account.type:traveler`, `account.type:company_manager,employee`, `account.type:platform_admin` |

Pipeline `web` : `PreventRequestForgery` (CSRF + origine) → `ContentSecurityPolicy` (nonce) → `TrackUserSession` (révocation, inactivité) → `EnsureAccountIsActive` → `HandleInertiaRequests`.

Le modèle d'authentification est `App\Modules\Identity\Models\User` (`config/auth.php`).

## Espaces métiers (LOOP 02)

| Espace | Chemin | Accès | Statut |
| --- | --- | --- | --- |
| Mes compagnies | `/compagnies` | `auth` | développé |
| Compagnie (administration) | `/app`, `/app/collaborateurs`, `/app/invitations`, `/app/roles`, `/app/journal`, `/app/acces-support` | `auth` + 2FA selon fonction + `company` + `can:<permission>` par écran | développé |
| Administration ECOM TOUCH | `/super-admin`, `/super-admin/compagnies`, `/super-admin/demandes`, `/super-admin/journal` | `auth` + 2FA + `platform` + `can:platform.*` | socle (LOOP 03 pour la suite) |
| Guichet, caisse, comptabilité, exploitation, parc, maintenance, colis, chauffeur, contrôleur | `/guichet`, `/caisse`, `/comptabilite`, `/exploitation`, `/parc`, `/maintenance`, `/colis`, `/chauffeur`, `/controleur` | `company` + permission du module | **planifié** : routes non enregistrées tant que le module n'est pas développé (D-031) |
| Voyageur | `/voyageur` | `account.type:traveler` | planifié (LOOP 22) |

La navigation est calculée à partir des permissions effectives dans la compagnie active (`tenancy.permissions`) et des permissions de plateforme : un lien n'apparaît que si l'écran existe et que l'utilisateur peut l'ouvrir. Les « tableaux de bord par métier » s'appuieront sur le même mécanisme (`company.view` + permission du module), écran par écran.

Pipeline `web` (LOOP 02) : … → `EnsureAccountIsActive` → `ResolveActiveCompany` → `HandleInertiaRequests`. Alias : `company` (compagnie active obligatoire), `platform` (rôle de plateforme obligatoire).

La double authentification est obligatoire pour les types de compte `platform_admin` et `company_manager`, pour tout rôle de plateforme, et pour les fonctions `owner`, `manager`, `company_admin` et `finance_manager` (`IDENTITY_2FA_REQUIRED_FOR_ROLES`).
