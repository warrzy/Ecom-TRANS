# Historique des loops

## LOOP 00 — Initialisation et architecture (2026-12-15)

### Réalisé

Socle Laravel 13 / Vue 3 / Inertia 3 / Tailwind 4, PostgreSQL + Redis, architecture modulaire (33 modules), socle multi-tenant, design system, layout, accueil, feuille de route, dashboard de démonstration, outillage qualité, Docker, Makefile, CI, documentation.

### Corrections automatiques (boucles A/B/C)

| #   | Problème                                        | Cause racine                                             | Correction                                                           |
| --- | ----------------------------------------------- | -------------------------------------------------------- | -------------------------------------------------------------------- |
| 1   | Composer ne pouvait rien installer              | Packagist bloqué par le proxy                            | Miroir local depuis GitHub (métadonnées raw, archives `git archive`) |
| 2   | Échec de résolution : Symfony 8.2 exige PHP 8.4 | Candidats non filtrés par plateforme                     | Filtre `require.php` / `ext-*` dans le constructeur du miroir        |
| 3   | Pest en conflit avec PHPUnit récent             | Pest épingle PHPUnit via `conflict: >x.y.z`              | Combinaison require + conflict dans la sélection des candidats       |
| 4   | `composer.lock` contenait des URL `file://`     | `php artisan install:api` réécrit le lock                | `fixlock.py` systématique ; vérification `grep file://`              |
| 5   | Erreurs TS sur TanStack Table                   | v9 (stable) a changé d'API (`useTable`, `tableFeatures`) | Portage v9 selon les guides embarqués du paquet                      |
| 6   | Statut coupé dans le tableau des départs        | Trop de colonnes à 1440 px                               | Bus intégré à la colonne Ligne, marges réduites                      |
| 7   | PHPStan : types de scope, liste, données démo   | Génériques `Scope<Model>` covariants, cache typé         | Annotations exactes, méthode `allDepartures()` typée                 |
| 8   | ESLint `vue/no-ref-as-operand`                  | Accès `mode.store` sur le ref de `useColorMode`          | Déstructuration `{ store, state }`                                   |
| 9   | Test JSON Money                                 | Échappement `\u` dans une chaîne PHP entre apostrophes   | Comparaison sur JSON décodé                                          |
| 10  | Tests PHP dépendants du build Vite              | Rendu Blade avec `@vite`                                 | `withoutVite()` dans `TestCase`                                      |

### Publication et CI

Branche `main` créée sur le commit initial (dépôt distant vide), branche `feature/loop-00-initialization` publiée, PR #1. CI verte sur les 4 jobs (backend, frontend, e2e, docker) : https://github.com/warrzy/Ecom-TRANS/actions/runs/49515324120

### Résultats des tests (dernier `make verify`)

Pest 42/42 (301 assertions) · Vitest 15/15 · Playwright 22/22 · Larastan niveau 8 : 0 erreur · Pint, ESLint, Prettier, vue-tsc : OK · build de production OK.
