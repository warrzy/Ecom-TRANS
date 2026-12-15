# TRANSPRO — par ECOM TOUCH

> Nom commercial depuis la LOOP 02 (anciennement « ECOM TRANS »). Le dépôt garde son nom `Ecom-TRANS`.

Plateforme SaaS de gestion des compagnies de transport routier de voyageurs, de colis et de marchandises en Afrique de l'Ouest — par **ECOM TOUCH**.

[![CI](https://github.com/warrzy/Ecom-TRANS/actions/workflows/ci.yml/badge.svg)](https://github.com/warrzy/Ecom-TRANS/actions/workflows/ci.yml)

> Statut : **LOOP 00 validée**, **LOOP 01 validée** (authentification et sécurité). Prochaine étape : LOOP 02.

## Démarrage rapide

### Avec Docker

```bash
cp .env.example .env            # renseigner DB_PASSWORD
make up                          # app, nginx, PostgreSQL, Redis, Mailpit, Horizon, scheduler
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
npm ci && npm run build          # ou npm run dev
```

Application : http://localhost:8080 · Mailpit : http://localhost:8025

### Sans Docker (PHP 8.3, Node 22, PostgreSQL 16, Redis 7 installés)

```bash
make doctor     # vérifie l'environnement
make setup      # dépendances, .env, clé, migrations, assets
make seed       # compagnies de démonstration
make dev        # http://127.0.0.1:8000
```

## Pages disponibles

| URL                                                                 | Description                                                                         |
| ------------------------------------------------------------------- | ----------------------------------------------------------------------------------- |
| `/`                                                                 | Présentation publique                                                               |
| `/demo`                                                             | Dashboard de démonstration (si `ECOMTRANS_DEMO_ENABLED=true`, jamais en production) |
| `/connexion`, `/inscription`, `/inscription/compagnie`              | Connexion et inscriptions                                                           |
| `/espace`, `/compte/profil`, `/compte/securite`, `/compte/sessions` | Espace privé (authentification requise)                                             |
| `/feuille-de-route`                                                 | Avancement des 30 loops et des modules                                              |
| `/api/v1/health`                                                    | Santé de l'API (base, Redis)                                                        |

## Comptes et validation des compagnies

Une compagnie s'inscrit via `/inscription/compagnie` ; la demande est validée par ECOM TOUCH :

```bash
php artisan identity:company-applications                 # liste des demandes en attente
php artisan identity:company-applications --approve=12    # valide (crée la compagnie)
php artisan identity:company-applications --reject=12 --reason="Agrément manquant"
```

Canal SMS de développement : `IDENTITY_OTP_DRIVER=file` (codes dans `storage/framework/otp-outbox`) ou `mail` (aperçu dans Mailpit). En production, aucun SMS n'est envoyé tant qu'aucun fournisseur n'est branché.

## Commandes

| Commande                                           | Rôle                                                            |
| -------------------------------------------------- | --------------------------------------------------------------- |
| `make setup`                                       | Installation complète                                           |
| `make doctor`                                      | Audit de l'environnement (outils, extensions, services, réseau) |
| `make up` / `down` / `restart` / `logs`            | Environnement Docker                                            |
| `make dev`                                         | Serveur Laravel + file + Vite                                   |
| `make build`                                       | Build de production (avec vérification des types)               |
| `make migrate` / `make seed`                       | Base de données                                                 |
| `make test`                                        | Toutes les suites (Pest, Vitest, Playwright)                    |
| `make test-fast`                                   | Tests unitaires PHP + Vitest                                    |
| `make test-backend` / `test-frontend` / `test-e2e` | Suites séparées                                                 |
| `make lint` / `make format`                        | Style (Pint, ESLint, Prettier)                                  |
| `make typecheck` / `make analyse`                  | vue-tsc / Larastan niveau 8                                     |
| `make verify`                                      | Boucle qualité complète                                         |

## Documentation

- [CLAUDE.md](CLAUDE.md) — mémoire de travail et règles
- [docs/PROJECT_CONTEXT.md](docs/PROJECT_CONTEXT.md) · [ARCHITECTURE](docs/ARCHITECTURE.md) · [BUSINESS_RULES](docs/BUSINESS_RULES.md) · [DATABASE](docs/DATABASE.md)
- [DESIGN_SYSTEM](docs/DESIGN_SYSTEM.md) · [TESTING](docs/TESTING.md) · [SECURITY](docs/SECURITY.md) · [DEPLOYMENT](docs/DEPLOYMENT.md)
- [ROADMAP](docs/ROADMAP.md) · [PROGRESS](docs/PROGRESS.md) · [CURRENT_TASK](docs/CURRENT_TASK.md) · [DECISIONS](docs/DECISIONS.md) · [KNOWN_ISSUES](docs/KNOWN_ISSUES.md) · [LOOP_HISTORY](docs/LOOP_HISTORY.md)

© ECOM TOUCH — logiciel propriétaire.
