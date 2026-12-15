# CLAUDE.md — Mémoire de travail TRANSPRO

Lire ce fichier en premier à chaque session, puis `docs/CURRENT_TASK.md`, `docs/PROGRESS.md`, `docs/KNOWN_ISSUES.md`.

## Projet

TRANSPRO (anciennement ECOM TRANS ; éditeur ECOM TOUCH, signature « par ECOM TOUCH ») — SaaS multi-tenant de gestion des compagnies de transport routier (voyageurs, colis, marchandises) en Afrique de l'Ouest (BF, ML, NE, BJ, TG, CI). Français, XOF, Africa/Ouagadougou.
Dépôt : https://github.com/warrzy/Ecom-TRANS · branche principale `main` · une branche par loop (`feature/loop-XX-…`).

## Stack réelle

PHP 8.3 · Laravel 13 · PostgreSQL 16 · Redis 7 · Sanctum · Horizon · Spatie Permission 8 · Inertia v3 · Vue 3.5 + TypeScript 6 (strict) · Vite 8 · Tailwind 4 · composants façon shadcn-vue (reka-ui) · TanStack Table **v9** (API `useTable` + `tableFeatures`, pas v8) · Lucide (`@lucide/vue`) · Pest 4 · Vitest 5 · Playwright 1.63 · Larastan 3 (niveau 8) · Pint · ESLint 10 · Prettier.

## Règles impératives

- Architecture : `app/Modules/<Module>/` ; un module est actif s'il a `<Module>ServiceProvider` (étend `Core\Support\ModuleServiceProvider`). Routes `Routes/web.php`, `Routes/api.php` (préfixe `/api/v1`), migrations `Database/Migrations` chargées automatiquement.
- Contrôleurs finaux, invocables et légers → Actions → modèles. Validation en FormRequest. `declare(strict_types=1)` partout (test d'architecture).
- Tout modèle appartenant à une compagnie utilise `Tenancy\Concerns\BelongsToTenant` (filtre `company_id`, sécurisé par défaut : sans tenant → aucune ligne). Cache : `TenantContext::key()`, fichiers : `TenantContext::storagePath()`.
- Argent : entiers XOF (`Core\Support\Money`), jamais de float.
- Identité (LOOP 01) : modèle `App\Modules\Identity\Models\User` ; jamais de type de compte, statut ou rôle issu de la requête ; secrets jamais journalisés (`SecurityLog::sanitize`, `dontFlash`) ; SMS via `Contracts\OtpChannel` (pilote `null` en production).
- Espaces : public, `/demo` (démonstration), invités (`guest`), privé (`/espace`, `/compte/*`) ; cloisonnement futur via `account.type:…`.
- UI : aucune navigation fictive, aucune fonctionnalité présentée comme opérationnelle si elle ne l'est pas. Données de démonstration toujours étiquetées ; mode démo forcé à `false` en production.
- Jamais : supprimer un test pour masquer un problème, désactiver TLS, versionner un secret, force push.

## Socle LOOP 02 (à réutiliser, ne pas recréer)

- Compagnie active : `Companies\Support\ActiveCompany` ; routes métier : middleware `company` + `can:<ressource.action>` ; plateforme : `platform` + `can:platform.*`.
- Droits : `Companies\Access\PermissionCatalog` / `RoleMatrix` (source unique ; `access:sync`, `access:matrix > docs/PERMISSIONS_MATRIX.md`) ; garde-fous dans `Companies\Support\AccessGuard` (toujours passer par lui dans les Actions).
- Journal : `Audit\Support\AuditLogger::record()` (jamais de secret ; assaini).
- E-mails : étendre `Notifications\Mail\TransproMailNotification` (file, journal, anti-doublon) ; jamais d'envoi réel en test.
- API : contrat `docs/api/openapi.yaml` d'abord, puis `npm run api:types` ; réponses via `Core\Http\Api\ApiResponse` ; tests de contrat obligatoires.
- Hors ligne : `resources/js/offline/outbox.ts` ; matériel : `resources/js/hardware/*`.

## Identité de marque

- Nom, signature, couleurs et fichiers de logo : `config/brand.php` (partagé à Inertia sous `brand`, composable `useBrand()`), logos dans `public/brand/`, composants `AppLogo` / `BrandMark`. Ne jamais écrire le nom en dur dans un composant.
- Identifiants techniques conservés malgré le rebranding (D-025) : dépôt `Ecom-TRANS`, `config('ecomtrans')`, variables `ECOMTRANS_*`, bases `ecomtrans*`, clés localStorage `ecomtrans-*`.
- Contrastes : `--primary` clair = #047857 (texte blanc AA), orange = fond avec texte #0F172A ; test `tests/e2e/a11y.spec.ts` (axe, WCAG 2.1 AA, thèmes clair et sombre) obligatoire.
- Captures : tout QR code, secret ou code de récupération porte `data-sensitive` (flouté par la fixture Playwright) ; les scénarios 2FA n'enregistrent ni trace ni vidéo.

## Règles permanentes à évaluer dans chaque loop

Chaque loop documente, dans `docs/PROGRESS.md`, son impact sur : compatibilité Web, Android, iOS, PWA, tablettes et terminaux tactiles de guichet ; API `/api/v1` indépendante du frontend ; administration centrale SaaS ; tableaux de bord par métier ; isolation multi-tenant ; abonnements et paiements (SaaS séparés des paiements billets) ; fonctionnement hors connexion contrôlé ; e-mails transactionnels (SMTP Hostinger) et marketing (API MailerLite) ; notifications push ; équipements physiques (impression thermique 58/80 mm, ESC/POS, lecture QR et codes-barres). Une fonctionnalité non développée n'est jamais présentée comme disponible.

## Commandes

`make help` · `make verify` (boucle qualité complète) · `make test-fast` · `make dev` · `make doctor`.

## Environnement sandbox Claude (particularités)

- packagist.org, Docker Hub et cdn.playwright.dev sont bloqués ; GitHub (git + raw) et registry.npmjs.org sont ouverts.
- Dépendances Composer : `tools/composer-mirror/make-mirror.sh install|update` (miroir local construit depuis les sources GitHub officielles ; le `composer.lock` versionné garde les URL GitHub officielles). Après toute commande qui réécrit le lock (`composer require`, `php artisan install:*`), relancer `python3 tools/composer-mirror/fixlock.py composer.lock` et vérifier `grep -c file:// composer.lock` = 0.
- Navigateurs Playwright préinstallés dans `/opt/pw-browsers` (chromium-1243 ↔ @playwright/test **1.63.0**, ne pas monter la version sans vérifier).
- Démarrer les services : `service postgresql start && service redis-server start` (rôle `ecomtrans` / mot de passe `secret`, bases `ecomtrans` et `ecomtrans_testing`).
- Tests E2E : base `ecomtrans_e2e` (créer si absente), réinitialisée par `tests/e2e/global-setup.ts` ; comptes `*@e2e.test` / `E2e-Passw0rd-2026`.
- Le démon Docker n'est pas disponible ici : la validation réelle de Docker Compose est faite par le job CI `docker`.
- CI : `gh api repos/warrzy/Ecom-TRANS/actions/runs?branch=<branche>` (GraphQL indisponible ; PR via `gh api repos/warrzy/Ecom-TRANS/pulls`). Le dépôt est public.
- Ne jamais écrire de texte contenant des backticks dans un heredoc non protégé (`<<EOF`) : le shell les exécute. Utiliser `<<'EOF'` ou un fichier.
