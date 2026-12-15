# Avancement

| Loop  | Statut                   | Résumé                                                                                                                               |
| ----- | ------------------------ | ------------------------------------------------------------------------------------------------------------------------------------ |
| 00    | 🟢 Validée le 15/12/2026 | 20/20 critères prouvés (ci-dessous) ; CI GitHub Actions verte : [run](https://github.com/warrzy/Ecom-TRANS/actions/runs/49515324120) |
| 01    | 🟢 Validée le 15/12/2026 | PR #2 fusionnée ; CI verte : [run](https://github.com/warrzy/Ecom-TRANS/actions/runs/49632741159) |
| 02    | 🟢 Livrée le 16/12/2026  | Sous-lots 02.A à 02.E (PR #3 à #7), CI verte à chaque fusion ; détail ci-dessous |
| 03–29 | ⚪ Planifiées            | Voir ROADMAP.md |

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


## LOOP 02 — état par fonctionnalité

Légende : **développé** (code + tests) · **testé** (preuve automatisée) · **partiel** · **préparé** (contrat/architecture/code non branché) · **planifié** · **bloqué**.

| Domaine | Statut | Preuves |
| --- | --- | --- |
| Rebranding TRANSPRO (logo, manifeste, e-mails, interfaces) | développé, testé | captures, `PagesTest`, E2E `home` |
| Accessibilité WCAG 2.1 AA (11 pages, clair/sombre) | testé | E2E `a11y.spec.ts` (axe-core) |
| Multi-compagnies, compagnie active, changement, mémorisation | développé, testé | `ActiveCompanyTest`, E2E `companies.spec.ts` |
| Rôles Spatie par compagnie (21 système + personnalisés), matrice | développé, testé | `AccessCatalogTest`, PERMISSIONS_MATRIX.md (généré, vérifié) |
| Garde-fous (auto-attribution, délégation, propriétaire) | développé, testé | `MembershipSecurityTest` |
| Isolation SQL/Eloquent, cache, fichiers, files, journal | développé, testé | `TenantIsolationTest` |
| Isolation statistiques, recherche, webhooks | préparé | MULTITENANCY.md |
| Accès support temporaire | développé, testé | `PlatformAndSupportTest` |
| Écrans collaborateurs, invitations, rôles, journal, accès support | développé, testé | `WorkspaceHttpTest`, E2E `workspace.spec.ts`, `responsive-workspace.spec.ts` |
| Socle `/super-admin` | partiel (consultation) | `WorkspaceHttpTest` ; gestion en LOOP 03 |
| Espaces guichet, caisse, comptabilité, exploitation, parc, maintenance, colis, chauffeur, contrôleur, voyageur | planifié (non routés, D-031) | ARCHITECTURE.md |
| API v1 + OpenAPI + client TypeScript | développé, testé | `tests/Feature/Api/*`, `api-client.test.ts`, `api:check` |
| Application Capacitor | préparé | MOBILE_ARCHITECTURE.md |
| E-mails transactionnels (modèles, file, journal, anti-doublon, bac à sable) | développé, testé | `EmailTest` |
| SMTP Hostinger | préparé — **connexion réelle non validée** (aucun identifiant fourni) | SMTP_CONFIGURATION.md |
| MailerLite | préparé (client testé avec une API simulée, non branché) | `EmailTest` |
| PWA (manifeste, service worker, hors ligne, mises à jour, connectivité) | développé, testé | `PwaTest`, E2E `pwa.spec.ts` |
| File hors connexion (outbox) | développé, testé ; non branchée à un écran | `outbox.test.ts` |
| Vente hors ligne (inventaire de sièges par appareil) | planifié | OFFLINE_STRATEGY.md |
| Équipements : ESC/POS 58/80 mm, tiroir, douchette, simulateurs | développé, testé ; transports natifs planifiés | `hardware.test.ts` |
| Abonnements et paiements SaaS | planifié | SUBSCRIPTIONS.md |
| Notifications push | planifié (LOOP 20) | NOTIFICATIONS.md |

### Évaluation des règles permanentes (LOOP 02)

| Règle | Impact |
| --- | --- |
| Web, tablettes, mobile | navigation mobile par onglets, tableaux → cartes, dialogues en feuille ; E2E desktop/tablette/mobile |
| Android, iOS, Capacitor | API v1 par jeton d'appareil, CORS Capacitor, client partagé |
| PWA | socle installable, hors ligne contrôlé |
| Terminaux de guichet | cibles tactiles 44 px, adaptateurs imprimante/douchette, mises à jour sans rechargement surprise |
| API indépendante | toutes les fonctions de la LOOP 02 sont exposées en `/api/v1` |
| Administration SaaS | socle `/super-admin`, rôles de plateforme |
| Tableaux de bord par métier | navigation et accès calculés depuis les permissions (modules à venir) |
| Multi-tenant | voir ci-dessus |
| Abonnements | permissions séparées des droits d'abonnement (documenté) |
| Hors connexion | file locale, règle anti double réservation |
| SMTP Hostinger / MailerLite | configuration prête, non validée en réel |
| Push | planifié |
| Équipements, impression thermique, QR | adaptateurs et simulateurs |
