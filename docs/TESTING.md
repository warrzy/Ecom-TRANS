# Tests et qualité

| Outil                | Portée                                                                                              | Commande             | État LOOP 00               |
| -------------------- | --------------------------------------------------------------------------------------------------- | -------------------- | -------------------------- |
| Pest 4               | Unit (`tests/Unit`), Arch (`tests/Arch`), Feature (`tests/Feature`, PostgreSQL `ecomtrans_testing`) | `make test-backend`  | 42 tests, 301 assertions ✔ |
| Vitest 5             | Utilitaires et composants (`tests/frontend`, jsdom)                                                 | `make test-frontend` | 15 tests ✔                 |
| Playwright 1.63      | Parcours réels (`tests/e2e`) : bureau 1440, tablette 834, mobile Pixel 7                            | `make test-e2e`      | 22 tests ✔                 |
| Larastan 3           | `app`, `database`, `routes`, `tests/Fixtures` — niveau 8                                            | `make analyse`       | 0 erreur ✔                 |
| Pint                 | Style PHP (preset laravel)                                                                          | `make lint`          | ✔                          |
| ESLint 10 + Prettier | Vue/TS                                                                                              | `make lint`          | ✔                          |
| vue-tsc              | TypeScript strict                                                                                   | `make typecheck`     | ✔                          |

## Intégration continue

Jobs `backend`, `frontend`, `e2e` et `docker` sur chaque PR et sur `main`. Le job `docker` construit les images (dev et production), démarre la pile, attend les healthchecks, migre les bases applicative et de test, vérifie la santé via Nginx, Horizon et le scheduler, affiche les journaux en cas d'échec et arrête proprement les conteneurs.

## Environnement E2E isolé

`tests/e2e/global-setup.ts` réinitialise la base `ecomtrans_e2e` avec `E2eSeeder` (comptes `*@e2e.test`, mot de passe `E2e-Passw0rd-2026`, secret TOTP fixe), vide le cache dédié et la boîte d'envoi OTP. Le serveur est lancé avec `php artisan serve --no-reload` pour recevoir l'environnement de `tests/e2e/env.ts` (base, préfixes de cache, pilote OTP `file`). Les codes SMS sont lus dans `storage/framework/otp-outbox`.

## Garde-fous E2E

`tests/e2e/fixtures.ts` fait échouer tout test qui produit une erreur console, une exception de page ou une réponse HTTP ≥ 400 de l'application.

## Boucles d'autocorrection

- **A — rapide** (après chaque modification) : `make test-fast`, `make typecheck`, tests ciblés (`vendor/bin/pest --filter=…`, `npx vitest run fichier`).
- **B — fonctionnelle** (après chaque fonctionnalité) : migrations, isolation tenant, validations, Playwright ciblé (`npx playwright test tests/e2e/x.spec.ts`), console/réseau, responsive.
- **C — globale** (avant de clore une phase) : `make verify`.

## Conventions

- Toute règle métier a un test (référencé dans `BUSINESS_RULES.md`).
- Tout modèle tenant a un test d'isolation.
- Ne jamais supprimer/affaiblir un test pour le faire passer ; ne jamais annoncer un test comme réussi sans l'avoir exécuté.
- PHPStan n'analyse pas les fichiers de test Pest (closures `$this` non typables sans extension) — décision D-008.
