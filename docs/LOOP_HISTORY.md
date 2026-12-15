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

## LOOP 01 — Authentification et sécurité (2026-12-15)

### Réalisé

Module Identity complet : connexion e-mail/téléphone, se souvenir de moi, déconnexion, mot de passe oublié (lien ou SMS), vérification e-mail et téléphone, changement de mot de passe, statuts de compte, inscription voyageur, demande et validation de compagnie, invitations (création, expiration, révocation, activation), 2FA TOTP avec QR code et codes de récupération, obligation configurable, sessions par appareil et historique, CSP à nonce, journal de sécurité assaini, profil complet avec photo et préférences, 16 nouvelles pages Inertia, séparation des espaces.

### Corrections automatiques (boucles A/B/C)

| #   | Problème                                                       | Cause racine                                                                  | Correction                                                                   |
| --- | -------------------------------------------------------------- | ----------------------------------------------------------------------------- | ---------------------------------------------------------------------------- |
| 1   | Erreur 500 sur `/espace` juste après création d'un utilisateur | Mode strict Eloquent : colonnes 2FA absentes d'une instance fraîchement créée | `refresh()` après création, lecture brute des attributs 2FA, factory alignée |
| 2   | Comptage `tinker` vide dans le job Docker                      | Pas de TTY                                                                    | Requête `psql`                                                               |
| 3   | Test de verrouillage attendant un HTTP 429                     | Une `ValidationException` en requête web redirige toujours                    | Assertion sur le message de verrouillage                                     |
| 4   | Déconnexion sans révocation dans les tests                     | Le client de test ne renvoie pas le cookie de session                         | Aide `sameBrowser()`                                                         |
| 5   | Test CSRF permissif (302 ou 419)                               | CSRF désactivé en tests                                                       | Vérification du pipeline de chaque route modifiante                          |
| 6   | Laravel 13 : `ValidateCsrfToken` absent du groupe `web`        | Remplacé par `PreventRequestForgery`                                          | Test mis à jour                                                              |
| 7   | Route `storage/{path}` hors protection                         | Service des fichiers privés activé par défaut                                 | `serve => false`                                                             |
| 8   | Avertissement ESLint `v-html` (QR code)                        | SVG injecté                                                                   | QR servi en image `data:`                                                    |
| 9   | Validation automatique du code OTP jamais déclenchée           | Relecture de `model.value` avant la mise à jour de la prop parente            | Comparaison sur la valeur locale ; test Vitest avec `v-model` réel           |
| 10  | Champ OTP non vidé après une erreur                            | État interne non synchronisé avec le parent                                   | Synchronisation descendante                                                  |
| 11  | « Très faible » affiché pour un mot de passe conforme          | Plafond trop sévère pour les mots courants                                    | Plafond à « Moyen »                                                          |
| 12  | Mots de passe effacés après une erreur d'inscription           | `form.reset` systématique                                                     | Conservation après erreur (D-023)                                            |
| 13  | Sélecteurs E2E ambigus et navigation avant fin de connexion    | Astérisque des libellés requis, course                                        | `getByRole` par nom accessible, `loginAs()`                                  |
| 14  | Commandes exécutées depuis un heredoc de documentation         | Heredoc non protégé contenant des backticks                                   | Règle ajoutée à CLAUDE.md ; scripts écrits dans des fichiers                 |

### Résultats (dernier `make verify`)

Pest 153/153 (744 assertions) · Vitest 25/25 · Playwright 54/54 (bureau, tablette, mobile) · Larastan niveau 8 : 0 erreur · Pint, ESLint, Prettier, vue-tsc : OK · build de production OK. Régression LOOP 00 : 42 tests Pest, 15 Vitest et 22 Playwright toujours verts (1 test adapté : module Identity désormais actif ; chemins `/dashboard` → `/demo`).

### Publication et CI

Branche `feature/loop-01-authentication-security`, PR #2 (empilée sur #1). CI verte au premier passage sur les 4 jobs : https://github.com/warrzy/Ecom-TRANS/actions/runs/49565414932

## LOOP 02 — Multi-tenant, rôles et permissions (2026-12-16)

### Réalisé

Cinq sous-lots fusionnés par commit de fusion (sans force push) après CI verte :

- **02.A (#3)** : rebranding TRANSPRO (logo SVG original et déclinaisons, manifeste, identité centralisée), inscription compagnie en 3 étapes, carte animée, navigation mobile par onglets, contrastes AA et audit axe-core, floutage des secrets 2FA dans les captures.
- **02.B (#4)** : Spatie teams par compagnie, 21 rôles système, rôles personnalisés, catalogue et matrice générée, compagnie active, refus par défaut, garde-fous, rôles de plateforme, accès support, journal d'audit, isolation des files.
- **02.C (#5)** : espace `/app` (collaborateurs, invitations, rôles, journal, accès support), socle `/super-admin`, adhésion multi-compagnies par invitation, 2FA des fonctions à privilèges.
- **02.D (#6)** : API v1 (jetons d'appareil, 2FA par défi, compte, compagnies, collaborateurs, invitations, rôles), contrat OpenAPI 3.1, tests de contrat, client TypeScript.
- **02.E (#7)** : e-mails transactionnels (modèles TRANSPRO, file, journal, anti-doublon, bac à sable, SMTP depuis /super-admin, test), MailerLite (préparé), PWA, file hors connexion, adaptateurs matériels, documentation (25 documents).

### Corrections automatiques (boucles A/B/C)

| # | Problème | Cause racine | Correction |
| --- | --- | --- | --- |
| 1 | Job CI Docker en échec après rebranding | contrôle `grep "ECOM TRANS"` hors du périmètre du remplacement | contrôle sur TRANSPRO |
| 2 | Test E2E des départs en échec le soir | « Prochains départs » limités au jour courant | fenêtre glissante de 24 h (D-030) |
| 3 | Contrastes insuffisants (axe) | blanc sur #059669 (3,8:1), texte gris clair | primaire #047857, textes et badges assombris (D-026) |
| 4 | Migration Spatie teams en échec sur base neuve | tables créées directement en mode teams | migration à deux chemins (base existante / neuve) |
| 5 | Déconnexion après changement de compagnie | régénération de session pendant des requêtes en vol | régénération supprimée (D-032) |
| 6 | Compagnie résiduelle entre requêtes API | résolution faite une seule fois par instance | résolution systématique après authentification (D-037) |
| 7 | Rechargement inattendu au premier passage PWA | `controllerchange` lors de `clients.claim()` | rechargement uniquement après mise à jour acceptée |
| 8 | `openapi-typescript` incompatible | dépendance de TypeScript 5 | générateur maison testé (D-035) |
| 9 | Élisions « d'TRANSPRO » | remplacement automatique du nom | corrigées à la main |
