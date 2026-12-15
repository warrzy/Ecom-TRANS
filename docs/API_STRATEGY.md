# Stratégie API (API First)

Statut LOOP 02 : **développé et testé** pour l'authentification, le compte, les compagnies, les collaborateurs, les invitations, les rôles et les permissions. Les modules métiers (billets, colis, caisse…) suivront le même contrat.

## Principes

- **Une seule logique métier** : les contrôleurs web (Inertia) et API appellent les mêmes Actions (`app/Modules/*/Actions`). Aucune règle n'est dupliquée dans l'API.
- **Contrat d'abord** : `docs/api/openapi.yaml` (OpenAPI 3.1) est la source. `npm run api:types` génère `docs/api/openapi.json` (lu par les tests PHP) et `resources/js/api/schema.d.ts` + `routes.ts` (client TypeScript). `npm run api:check` (CI) échoue si un fichier généré n'est pas à jour.
- **Versionnement** : préfixe `/api/v1`, noms de routes `api.v1.*`. Une rupture de contrat ouvrira `/api/v2` ; `v1` reste maintenue pendant la transition.

## Authentification

| Client | Mécanisme |
| --- | --- |
| Web (Inertia) | session + cookie (CSRF), inchangé |
| Mobile (Capacitor), caisse Android, terminal Windows, PWA hors navigateur | jeton Bearer Sanctum **par appareil** (`POST /auth/token`) |

- Un appareil (`device_id`, UUID généré à l'installation) a un seul jeton ; une reconnexion remplace l'ancien.
- Expiration : 30 jours (`SANCTUM_EXPIRATION`, minutes). Révocation : `POST /auth/logout` (appareil courant), `DELETE /me/devices/{id}` (autre appareil). Un compte suspendu perd ses jetons à la requête suivante (`account_inactive`).
- Double authentification : `POST /auth/token` répond **202** avec un `challenge_token` chiffré (5 min, usage unique, 5 essais), puis `POST /auth/two-factor`. Les comptes à 2FA obligatoire mais non configurée reçoivent `two_factor_enrollment_required` (configuration depuis le web).
- Verrouillage après 5 échecs par identifiant et IP ; message générique (aucune énumération des comptes).
- Le jeton en clair n'est montré qu'une fois ; seule son empreinte SHA-256 est stockée.

## Compagnie active

En-tête `X-Company: <uuid>` à chaque requête métier (recommandé pour les appareils partagés), sinon la dernière compagnie mémorisée (`POST /companies/{id}/activate`). Une compagnie demandée explicitement et non autorisée n'est jamais remplacée par une autre : `403 company_required`.

## Format

Succès : `{"data": …}` ; listes paginées : `{"data": [...], "meta": {current_page, last_page, per_page, total}, "links": {prev, next}}`.

Erreur : `{"message": "…", "code": "…", "errors": {champ: [messages]}?}`.

| Code | HTTP | Sens |
| --- | --- | --- |
| `validation_failed` | 422 | données invalides (`errors`) |
| `unprocessable` | 422 | règle métier refusée (message explicite) |
| `unauthenticated` | 401 | jeton absent, expiré ou révoqué |
| `forbidden` | 403 | permission manquante ou garde-fou métier |
| `company_required` | 403 | aucune compagnie active valide |
| `account_inactive` | 403 | compte suspendu ou désactivé |
| `two_factor_enrollment_required` | 403 | 2FA obligatoire non configurée |
| `not_found` | 404 | ressource absente ou appartenant à une autre compagnie |
| `too_many_requests` | 429 | limitation de débit (`Retry-After`) |
| `server_error` | 500 | erreur interne (aucun détail exposé) |

Pagination : `page`, `per_page` (1 à 100). Filtres et tri explicitement listés dans le contrat (`sort=-joined_at`…) ; tout autre valeur est refusée (422).

## Limitation de débit

`throttle:api` : 120 requêtes/min par utilisateur (ou IP). Authentification : limiteurs `auth`, `registration`, `password-reset`. Invitations : 20/min.

## Tests

- `tests/Feature/Api/AuthApiTest.php`, `CompanyApiTest.php` : comportements.
- `tests/Feature/Api/ContractTest.php` : toute route `/api/v1` est documentée (et réciproquement) ; les réponses réelles sont validées contre les schémas.
- `tests/frontend/api-client.test.ts` : client TypeScript.

## Idempotence (préparé)

L'en-tête `Idempotency-Key` est autorisé (CORS) ; il sera exigé par les opérations de vente hors ligne (LOOP 24, voir OFFLINE_STRATEGY.md).
