# Déploiement

## Développement (Docker Compose — `compose.yaml`)

| Service           | Image                                               | Port hôte               |
| ----------------- | --------------------------------------------------- | ----------------------- |
| app (PHP-FPM 8.3) | `docker/php/Dockerfile` cible `development`         | —                       |
| nginx             | nginx:1.27-alpine                                   | 8080 (`APP_PORT`)       |
| pgsql             | postgres:16-alpine (crée aussi `ecomtrans_testing`) | 5432                    |
| redis             | redis:7-alpine                                      | 6379                    |
| mailpit           | axllent/mailpit                                     | 1025 (SMTP), 8025 (web) |
| horizon           | même image que app, `php artisan horizon`           | —                       |
| scheduler         | même image que app, `php artisan schedule:work`     | —                       |

```bash
cp .env.example .env && $EDITOR .env   # DB_PASSWORD obligatoire
make up
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

Dans les conteneurs, `DB_HOST=pgsql`, `REDIS_HOST=redis`, `MAIL_HOST=mailpit` sont injectés par Compose.

## Image de production

`docker build -f docker/php/Dockerfile --target production -t ecomtrans-app .` — dépendances sans dev, autoloader optimisé, assets compilés dans une étape Node séparée.

## Production (à finaliser en LOOP 29)

- `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true`, `ECOMTRANS_DEMO_ENABLED` sans effet.
- `php artisan migrate --force && php artisan optimize` à chaque déploiement.
- Horizon supervisé, scheduler actif, sauvegardes PostgreSQL chiffrées et testées.

## CI (`.github/workflows/ci.yml`)

Jobs `backend` (Pint, Larastan, Pest sur PostgreSQL/Redis), `frontend` (ESLint, Prettier, vue-tsc, Vitest, build), `e2e` (Playwright Chromium, rapport en artefact si échec).
