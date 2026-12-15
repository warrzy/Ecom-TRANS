# Changelog

Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) · versionnage sémantique à partir de la première mise en production.

## LOOP 01 — validée le 15/12/2026

### Ajouté

- Module Identity : connexion par e-mail ou téléphone (libphonenumber, E.164), « se souvenir de moi », déconnexion, anti-énumération, limitation des tentatives, pot de miel.
- Inscription voyageur, demande d'inscription de compagnie et validation (`identity:company-applications`), invitations d'employés (e-mail ou SMS) avec expiration, révocation et activation au premier accès.
- Mot de passe oublié par lien e-mail ou code SMS, vérification e-mail et téléphone, changement de mot de passe.
- Double authentification TOTP (QR code, codes de récupération à usage unique, obligation configurable).
- Sessions par appareil : liste, révocation, déconnexion des autres appareils, révocation générale, expiration après inactivité ; historique de sécurité.
- Profil : photo, identité, contact, pays, ville, langue, fuseau, préférences de notification et d'affichage.
- Content-Security-Policy à nonce, journal de sécurité assaini, abstraction OTP (SMS/WhatsApp).
- 16 pages (connexion, inscriptions, invitation, mot de passe, vérifications, 2FA, compte suspendu, espace, profil, sécurité, sessions).

### Modifié

- Dashboard de démonstration déplacé vers `/demo`.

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
