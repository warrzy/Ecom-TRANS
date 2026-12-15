# Changelog

Format : [Keep a Changelog](https://keepachangelog.com/fr/1.1.0/) · versionnage sémantique à partir de la première mise en production.

## LOOP 02.E — e-mails, PWA et fondations (LOOP 02 livrée)

### Ajouté

- E-mails transactionnels : modèles HTML TRANSPRO en français, mise en file avec nouvelles tentatives, journal sans contenu, anti-doublon, bac à sable ; bienvenue, activation, statut d'appartenance, alerte de droits sensibles.
- `/super-admin/e-mails` : configuration SMTP (Hostinger par défaut) chiffrée en base, e-mail de test réel, journal ; MailerLite préparé.
- PWA : service worker versionné, page hors ligne, mises à jour proposées, bandeau de connectivité, cache limité aux ressources publiques.
- Adaptateurs matériels (ESC/POS 58/80 mm, tiroir-caisse, douchette) et simulateurs ; file d'opérations hors connexion cloisonnée par compagnie.
- Documentation : 25 documents à jour, état par fonctionnalité (développé / testé / partiel / préparé / planifié).

## LOOP 02.D — API v1

### Ajouté

- Authentification API par jeton Sanctum par appareil (expiration, remplacement par appareil, double authentification par défi), déconnexion, inscription voyageur, mot de passe oublié.
- Compte : profil, appareils (liste, révocation), sessions web.
- Compagnies (liste, activation, compagnie active par en-tête `X-Company`), collaborateurs (recherche, filtres, tri, pagination), invitations, rôles et catalogue des permissions.
- Format JSON standard et codes d'erreur stables ; CORS pour Capacitor.
- Contrat OpenAPI 3.1 (`docs/api/openapi.yaml`), tests de contrat (routes et schémas), client TypeScript généré.

## LOOP 02.C — collaborateurs et espaces

### Ajouté

- Espace compagnie `/app` : tableau de bord réel, collaborateurs (recherche, filtres rôle/statut, tableau desktop et cartes mobile, pagination serveur), fiche collaborateur (rôles, permissions effectives, historique), suspension/réactivation/révocation avec motif.
- Invitations : envoi, relance (nouveau lien), annulation ; un compte existant rejoint une compagnie supplémentaire par invitation.
- Rôles et permissions : matrice consultable, éditeur de rôles personnalisés (délégation bornée visible).
- Journal d'audit de la compagnie et gestion des accès support.
- Socle `/super-admin` (indicateurs, compagnies, demandes, journal de plateforme), sans accès aux données métier.
- Navigation dynamique selon les permissions effectives ; barre d'onglets mobile alimentée par les espaces accessibles.
- 2FA obligatoire pour les fonctions à privilèges et les rôles de plateforme.

### Corrigé

- Déconnexion possible juste après un changement de compagnie (régénération de session supprimée, D-032).
- Élisions « d'TRANSPRO » laissées par le rebranding.

## LOOP 02.B — multi-tenant, rôles et permissions

### Ajouté

- Rôles Spatie par compagnie (mode « teams », `company_id`) : 21 rôles système, rôles personnalisés, catalogue de permissions `ressource.action` et matrice générée (`docs/PERMISSIONS_MATRIX.md`).
- Compagnie active : résolution session / dernière compagnie / en-tête `X-Company`, changement journalisé, sélecteur dans l'en-tête, page « Mes compagnies ».
- Refus par défaut des routes métier sans compagnie valide (middleware `company`).
- Cycle de vie des appartenances (suspension, réactivation, révocation) et garde-fous : pas d'auto-attribution, délégation bornée, rôle propriétaire réservé, dernier propriétaire protégé.
- Rôles de plateforme ECOM TOUCH sans accès aux données des compagnies ; accès support temporaire (72 h max), motivé, en lecture seule et journalisé.
- Journal d'audit append-only, assaini et isolé par compagnie (module Audit).
- Isolation des files d'attente : la compagnie voyage avec chaque job.
- Commandes `access:sync`, `access:matrix`, `access:expire-support` (planifiée toutes les heures).

### Corrigé

- Tableau « Prochains départs » du dashboard démo vide en soirée (fenêtre glissante de 24 h).

## LOOP 02.A — rebranding TRANSPRO et corrections UI

### Modifié

- Nom commercial : **TRANSPRO** (par ECOM TOUCH), anciennement ECOM TRANS ; identité centralisée (`config/brand.php`, `useBrand()`).
- Nouveau logo SVG original (horizontal clair/sombre, compact, icône, favicon, icônes PWA 192/512/maskable/Apple) et manifeste PWA.
- Inscription compagnie en 3 étapes (compagnie, responsable, sécurité) avec validation par étape et récapitulatif.
- Carte du réseau redessinée (fond, pays, golfe de Guinée) avec animations discrètes respectant `prefers-reduced-motion`.
- Contrastes WCAG AA (primaire #047857, texte sombre sur orange, badges), noms accessibles des liens de logo et des menus.
- Champs de formulaire harmonisés (44 px sur mobile), liens d'inscription tactiles sur l'écran de connexion.

### Ajouté

- Barre d'onglets mobile (3 destinations + menu complet).
- Audit d'accessibilité axe-core (clair et sombre) ; tests E2E de l'inscription en 3 étapes et de l'affichage des numéros internationaux.
- Floutage des QR codes et secrets 2FA dans les captures automatiques ; pas de trace ni de vidéo pour le scénario 2FA.

### Corrigé

- Double affichage de l'indicatif (+226) sur un numéro déjà enregistré.
- Mentions « LOOP 00 » retirées des interfaces.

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
