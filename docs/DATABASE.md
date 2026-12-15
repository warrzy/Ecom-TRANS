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
| company_memberships  | Utilisateur ↔ compagnie : fonction principale, statut (actif/suspendu/révoqué), type (membre/support), échéance, historique de statut, dernière utilisation                                                                                                                                                                                 |
| company_invitations  | Invitations (jeton en SHA-256, rôle, expiration, acceptation, révocation)                                                                                                                                                                        |
| company_applications | Demandes d'inscription de compagnies et leur instruction                                                                                                                                                                                         |

## LOOP 02

| Table | Rôle |
| --- | --- |
| roles (+ `company_id`, `label`, `description`, `is_system`) | rôles système (`company_id` NULL) et personnalisés ; unicité (compagnie, nom, garde) `NULLS NOT DISTINCT` |
| model_has_roles / model_has_permissions (+ `company_id`) | attributions par compagnie (Spatie teams), clé étrangère vers `companies` |
| users (+ `current_company_id`, `platform_role`) | dernière compagnie mémorisée ; rôle de plateforme ECOM TOUCH |
| audit_logs | journal d'audit append-only (compagnie ou plateforme, acteur, action, sujet, propriétés assainies, IP) |
| personal_access_tokens (+ `device_id`, `platform`, `ip_address`, `user_agent`) | jetons API par appareil |
| email_logs | journal des e-mails (modèle, destinataire, statut, clé anti-doublon) — jamais le contenu |
| platform_settings | réglages de plateforme chiffrés (SMTP…) |

## Seeders

`DatabaseSeeder` → `DemoCompaniesSeeder` (2 compagnies fictives marquées `settings.is_demo`, idempotent, ignoré en production).

`E2eSeeder` : comptes déterministes pour Playwright (base `ecomtrans_e2e`), refusé en production ; `multi@e2e.test` appartient à deux compagnies avec des rôles différents.
