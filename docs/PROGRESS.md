# Avancement

| Loop  | Statut                   | Résumé                                                                                                                               |
| ----- | ------------------------ | ------------------------------------------------------------------------------------------------------------------------------------ |
| 00    | 🟢 Validée le 15/12/2026 | 20/20 critères prouvés (ci-dessous) ; CI GitHub Actions verte : [run](https://github.com/warrzy/Ecom-TRANS/actions/runs/49515324120) |
| 01    | 🟠 En cours              | Branche `feature/loop-01-authentication-security`                                                                                    |
| 02–29 | ⚪ Planifiées            | Voir ROADMAP.md                                                                                                                      |

## LOOP 00 — critères d'acceptation et preuves

| #   | Critère                                 | Preuve                                                                                                                   |
| --- | --------------------------------------- | ------------------------------------------------------------------------------------------------------------------------ |
| 1   | Le projet démarre correctement          | `make dev` en local ; job CI `docker` : `docker compose up -d` puis `/up` en 200 via Nginx                               |
| 2   | Laravel fonctionne                      | Pest Feature (rendu Inertia) ; `/api/v1/health` renvoie `status: ok` en local et dans les conteneurs                     |
| 3   | Vue fonctionne                          | Playwright 22/22 : rendu et interactions réels dans Chromium                                                             |
| 4   | PostgreSQL est accessible               | Tests Pest sur PostgreSQL 16 ; santé `checks.database: true` ; `pg_isready` dans Docker                                  |
| 5   | Redis est accessible                    | Santé `checks.redis: true` ; `redis-cli ping` dans Docker                                                                |
| 6   | Les migrations fonctionnent             | `migrate --seed` sur `ecomtrans` et `migrate` sur `ecomtrans_testing` dans Docker ; idem en local                        |
| 7   | Docker Compose fonctionne               | Job CI `docker` : build dev et prod, 7 services démarrés, healthchecks, Horizon `running`, scheduler actif, arrêt propre |
| 8   | Le frontend compile                     | `npm run build` (local, CI `frontend`, image de production)                                                              |
| 9   | TypeScript est valide                   | `vue-tsc --noEmit` (strict) en local et en CI                                                                            |
| 10  | Le design system est opérationnel       | Jetons clair/sombre et composants ; E2E du mode sombre ; captures                                                        |
| 11  | Le dashboard fonctionne                 | E2E du dashboard (KPI, graphiques différés, tableau, filtres)                                                            |
| 12  | Le responsive est vérifié               | E2E bureau 1440, tablette 834, mobile Pixel 7 ; contrôle du débordement horizontal                                       |
| 13  | Les tests backend passent               | Pest 42/42 (301 assertions) en local et en CI `backend`                                                                  |
| 14  | Les tests frontend passent              | Vitest 15/15 en local et en CI `frontend`                                                                                |
| 15  | Les tests Playwright passent            | 22/22 en local et en CI `e2e`                                                                                            |
| 16  | Le build de production fonctionne       | `npm run build` et `docker build --target production` en CI                                                              |
| 17  | La documentation est à jour             | CLAUDE.md, README, CHANGELOG, 14 fichiers docs/                                                                          |
| 18  | Le Makefile fonctionne                  | `make verify` exécuté en entier (sortie 0) ; `make help`, `make doctor`                                                  |
| 19  | Aucun secret n'est versionné            | Contrôle de l'historique avant publication ; `.env` ignoré ; secrets CI générés à la volée                               |
| 20  | Les anomalies bloquantes sont corrigées | 12 corrections documentées (LOOP_HISTORY) ; aucune anomalie bloquante ouverte                                            |

L'installation Composer depuis les sources officielles, sans le miroir local, est prouvée par le job CI `backend` (`composer install` depuis `composer.lock`).
