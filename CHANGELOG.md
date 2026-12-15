# Changelog

Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) · versionnage sémantique à partir de la première mise en production.

## LOOP 00 — validée le 15/12/2026

### Ajouté

- Socle Laravel 13 (PHP 8.3), PostgreSQL, Redis, Sanctum, Horizon, Spatie Permission.
- Frontend Vue 3 + TypeScript strict + Inertia v3 + Tailwind 4, composants façon shadcn-vue.
- Monolithe modulaire `app/Modules` (33 modules, découverte automatique des fournisseurs).
- Socle multi-tenant : `Company`, `TenantContext`, `BelongsToTenant`, `TenantScope` (sécurisé par défaut).
- Valeurs `Money` (XOF entier) et `Country` (6 pays UEMOA).
- API versionnée `/api/v1/health`, en-têtes de sécurité HTTP.
- Design system ECOM TRANS (clair/sombre), layout SaaS (sidebar rétractable, navigation mobile, recherche ⌘K, notifications, fil d'Ariane, sélecteurs compagnie/agence).
- Page d'accueil, page feuille de route, dashboard de démonstration (KPI, graphiques différés, tableau des départs, activités, lignes).
- Tests : Pest (42), Vitest (15), Playwright (22) ; Larastan niveau 8 ; Pint ; ESLint ; Prettier.
- Docker Compose (app, nginx, pgsql, redis, mailpit, horizon, scheduler), Makefile, GitHub Actions.
- Outil de miroir Composer depuis GitHub (`tools/composer-mirror`).
- Job CI `docker` : validation réelle de Docker Compose (build, démarrage, santé, migrations, workers).
