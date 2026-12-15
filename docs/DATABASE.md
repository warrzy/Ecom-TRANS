# Base de données

PostgreSQL 16. Base applicative `ecomtrans`, base de test `ecomtrans_testing` (tests Pest en transactions via `RefreshDatabase`).

## Conventions

- Clés primaires `bigint` auto-incrémentées + `uuid` public (UUIDv7) pour les entités exposées.
- Toute table tenant-owned porte `company_id` (FK `companies`, index) — modèle avec `BelongsToTenant`.
- Montants : `bigint` en XOF. Jamais de `float`/`decimal` pour l'argent.
- Horodatages en `timestamp` ; fuseau applicatif `Africa/Ouagadougou` (UTC+0).
- `jsonb` pour les paramètres libres ; suppression logique (`deleted_at`) pour les entités métier.
- Migrations dans `app/Modules/<Module>/Database/Migrations` (les tables du framework restent dans `database/migrations`).

## Tables (LOOP 00)

| Table                                                 | Origine   | Rôle                                                                                                             |
| ----------------------------------------------------- | --------- | ---------------------------------------------------------------------------------------------------------------- |
| users, password_reset_tokens, sessions                | Laravel   | Utilisateurs (à enrichir en LOOP 01)                                                                             |
| cache, cache_locks, jobs, job_batches, failed_jobs    | Laravel   | Repli base si Redis indisponible                                                                                 |
| personal_access_tokens                                | Sanctum   | Jetons API                                                                                                       |
| permissions, roles, model_has_*, role_has_permissions | Spatie    | Rôles (mode _teams_ en LOOP 02)                                                                                  |
| companies                                             | Companies | Tenants : uuid, name, slug, legal_name, country_code, currency, timezone, status, settings (jsonb), soft deletes |

## Tables LOOP 01 (module Identity)

| Table                | Rôle                                                                                                                                                                                                                                             |
| -------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| users (étendue)      | `uuid`, `first_name`, `last_name`, `email` (nullable, unique insensible à la casse), `phone` (E.164, unique), vérifications, `status`, `account_type`, pays, ville, langue, fuseau, avatar, `preferences` (jsonb), 2FA chiffrée, `last_login_at` |
| user_sessions        | Sessions par appareil : empreinte de l'identifiant, IP, navigateur, système, appareil, « se souvenir », dernière activité, révocation                                                                                                            |
| security_events      | Journal des événements sensibles (type, IP, agent, métadonnées assainies)                                                                                                                                                                        |
| verification_codes   | Codes à usage unique (empreinte HMAC, expiration, essais)                                                                                                                                                                                        |
| company_memberships  | Utilisateur ↔ compagnie avec rôle (projection Spatie en LOOP 02)                                                                                                                                                                                 |
| company_invitations  | Invitations (jeton en SHA-256, rôle, expiration, acceptation, révocation)                                                                                                                                                                        |
| company_applications | Demandes d'inscription de compagnies et leur instruction                                                                                                                                                                                         |

## Seeders

`DatabaseSeeder` → `DemoCompaniesSeeder` (2 compagnies fictives marquées `settings.is_demo`, idempotent, ignoré en production).

`E2eSeeder` : comptes déterministes pour Playwright (base `ecomtrans_e2e`), refusé en production.
