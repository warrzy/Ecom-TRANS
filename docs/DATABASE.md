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

## Seeders

`DatabaseSeeder` → `DemoCompaniesSeeder` (2 compagnies fictives marquées `settings.is_demo`, idempotent, ignoré en production).
