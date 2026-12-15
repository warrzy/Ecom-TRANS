# ROADMAP — TRANSPRO

Source de vérité des statuts affichés dans l'application : `config/ecomtrans.php` (clé `loops`). Ce document détaille chaque loop ; il est mis à jour à la fin de chaque loop.

| Loop | Titre                                  | Dépend de  | Statut       |
| ---- | -------------------------------------- | ---------- | ------------ |
| 00   | Initialisation et architecture         | —          | 🟠 En cours  |
| 01   | Authentification et sécurité           | 00         | ⚪ Planifiée |
| 02   | Multi-tenant, rôles et permissions     | 01         | ⚪ Planifiée |
| 03   | Super administration SaaS              | 02         | ⚪ Planifiée |
| 04   | Compagnies, agences et gares           | 02         | ⚪ Planifiée |
| 05   | Gestion du parc automobile             | 04         | ⚪ Planifiée |
| 06   | Chauffeurs et personnel                | 04         | ⚪ Planifiée |
| 07   | Lignes, escales et tarification        | 04         | ⚪ Planifiée |
| 08   | Planning et gestion des voyages        | 05, 06, 07 | ⚪ Planifiée |
| 09   | Plans de sièges interactifs            | 05         | ⚪ Planifiée |
| 10   | Réservations et disponibilités         | 08, 09     | ⚪ Planifiée |
| 11   | Billetterie et guichet                 | 10         | ⚪ Planifiée |
| 12   | Paiements et Mobile Money              | 11         | ⚪ Planifiée |
| 13   | Embarquement et contrôle               | 11         | ⚪ Planifiée |
| 14   | Colis et bagages                       | 08         | ⚪ Planifiée |
| 15   | Gestion de caisse                      | 11, 12     | ⚪ Planifiée |
| 16   | Comptabilité et finances               | 15         | ⚪ Planifiée |
| 17   | Carburant et maintenance               | 05         | ⚪ Planifiée |
| 18   | GPS et géolocalisation                 | 08         | ⚪ Planifiée |
| 19   | CRM et fidélisation                    | 11         | ⚪ Planifiée |
| 20   | Notifications SMS, WhatsApp et e-mails | 02         | ⚪ Planifiée |
| 21   | Comparateur public intercompagnies     | 10         | ⚪ Planifiée |
| 22   | Espace voyageur                        | 21         | ⚪ Planifiée |
| 23   | Application chauffeur                  | 08, 13     | ⚪ Planifiée |
| 24   | PWA et mode hors connexion             | 11, 23     | ⚪ Planifiée |
| 25   | Business Intelligence                  | 16         | ⚪ Planifiée |
| 26   | Abonnements et monétisation            | 03         | ⚪ Planifiée |
| 27   | API et intégrations partenaires        | 02         | ⚪ Planifiée |
| 28   | Audit global et optimisation           | toutes     | ⚪ Planifiée |
| 29   | Déploiement et production              | 28         | ⚪ Planifiée |

## LOOP 00 — Initialisation et architecture

**Statut :** 🟢 Validée (15/12/2026) · **Dépendances :** —

**Objectifs.** Socle technique, architecture modulaire multi-tenant, design system, dashboard de démonstration, outillage qualité et CI.

**Tâches techniques**

- Laravel 13 + PostgreSQL + Redis
- Vue 3 / TypeScript strict / Inertia v3 / Tailwind 4
- app/Modules (33 modules), registre auto
- Socle Tenancy (TenantContext, BelongsToTenant)
- Design system, layout, accueil, dashboard démo
- Pest, Vitest, Playwright, Pint, Larastan, ESLint, Prettier
- Docker Compose, Makefile, GitHub Actions
- Documentation persistante

**Règles métier**

- Données démo clairement signalées, jamais en production
- Montants en entiers XOF

**Critères d'acceptation et tests**

- Tous les critères de la section 14 du prompt initial

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 01 — Authentification et sécurité

**Statut :** 🟢 Validée (15/12/2026) · **Dépendances :** 00

**Objectifs.** Connexion sécurisée des utilisateurs (session web + jetons Sanctum), réinitialisation et 2FA.

**Tâches techniques**

- Module Identity : User, profils
- Connexion / déconnexion / mot de passe oublié
- 2FA TOTP + codes de secours
- Limitation de débit, verrouillage, journal des connexions
- Politique de mots de passe, sessions actives
- API tokens Sanctum (scopes)

**Règles métier**

- Identifiant : e-mail ou téléphone international (+226…)
- Mot de passe ≥ 10 caractères, vérifié contre les fuites (option)
- 5 échecs → blocage temporaire

**Critères d'acceptation et tests**

- Parcours complets testés Pest + Playwright
- Aucune route métier accessible sans authentification

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 02 — Multi-tenant, rôles et permissions

**Statut :** 🟢 Livrée le 16/12/2026 (sous-lots 02.A à 02.E, PR #3 à #7) · **Dépendances :** 01

> Réalisé au-delà du périmètre initial : rebranding TRANSPRO, espace `/app`, socle `/super-admin`, API v1 et contrat OpenAPI, e-mails transactionnels (SMTP Hostinger), socle PWA, adaptateurs matériels, file hors connexion. Voir PROGRESS.md.

**Objectifs.** Rattachement des utilisateurs aux compagnies, résolution du tenant par requête, rôles Spatie par compagnie.

**Tâches techniques**

- Middleware de résolution du tenant
- Spatie Permission en mode teams (team = company)
- Rôles : super-admin, admin compagnie, chef d'agence, guichetier, contrôleur, chauffeur, comptable
- Policies par module
- Isolation cache/fichiers/jobs/notifications/exports

**Règles métier**

- Un utilisateur peut appartenir à plusieurs compagnies, un seul tenant actif à la fois
- Mode landlord réservé au super-admin, journalisé

**Critères d'acceptation et tests**

- Tests d'isolation sur chaque modèle tenant
- Aucune requête tenant sans scope (test d'architecture)

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 03 — Super administration SaaS

**Statut :** ⚪ Planifiée · **Dépendances :** 02

**Objectifs.** Espace ECOM TOUCH : gestion des compagnies, supervision, support.

**Tâches techniques**

- CRUD compagnies (onboarding)
- Suspension / réactivation
- Tableau de bord plateforme
- Impersonation auditée

**Règles métier**

- Une compagnie suspendue ne peut plus vendre

**Critères d'acceptation et tests**

- Actions super-admin auditées

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 04 — Compagnies, agences et gares

**Statut :** ⚪ Planifiée · **Dépendances :** 02

**Objectifs.** Paramétrage d'une compagnie : identité, agences, guichets, gares routières.

**Tâches techniques**

- Profil compagnie (logo, coordonnées, mentions légales)
- Agences, guichets, horaires
- Gares et points d'arrêt géolocalisés

**Règles métier**

- Une agence appartient à une seule compagnie

**Critères d'acceptation et tests**

- CRUD + validations + isolation

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 05 — Gestion du parc automobile

**Statut :** ⚪ Planifiée · **Dépendances :** 04

**Objectifs.** Véhicules, documents (assurance, visite technique), disponibilité.

**Tâches techniques**

- Véhicules, immatriculations, capacité
- Documents et alertes d'échéance
- Statuts : disponible, en service, maintenance, hors service

**Règles métier**

- Un véhicule aux documents expirés n'est pas affectable

**Critères d'acceptation et tests**

- Alertes planifiées testées

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 06 — Chauffeurs et personnel

**Statut :** ⚪ Planifiée · **Dépendances :** 04

**Objectifs.** Chauffeurs, contrôleurs, guichetiers : dossiers, permis, affectations.

**Tâches techniques**

- Fiches personnel, contrats
- Permis et catégories
- Disponibilités et repos

**Règles métier**

- Permis valide et catégorie compatible requis pour affectation

**Critères d'acceptation et tests**

- Règles d'affectation testées

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 07 — Lignes, escales et tarification

**Statut :** ⚪ Planifiée · **Dépendances :** 04

**Objectifs.** Lignes, escales ordonnées, distances, grilles tarifaires par tronçon.

**Tâches techniques**

- Lignes et escales
- Tarifs par tronçon et classe
- Tarifs bagages / colis
- Historique des tarifs

**Règles métier**

- Tarif en XOF entier
- Un tronçon = sous-séquence d'escales

**Critères d'acceptation et tests**

- Calcul de tarif testé

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 08 — Planning et gestion des voyages

**Statut :** ⚪ Planifiée · **Dépendances :** 05, 06, 07

**Objectifs.** Départs récurrents, génération des voyages, affectation bus et équipage.

**Tâches techniques**

- Modèles de planning
- Génération des voyages
- Affectation véhicule/chauffeur
- Statuts de voyage

**Règles métier**

- Pas de double affectation d'un bus ou chauffeur

**Critères d'acceptation et tests**

- Conflits d'affectation testés

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 09 — Plans de sièges interactifs

**Statut :** ⚪ Planifiée · **Dépendances :** 05

**Objectifs.** Gabarits de plans de sièges et sélection interactive (tactile).

**Tâches techniques**

- Éditeur de gabarit
- Composant de sélection
- Accessibilité clavier

**Règles métier**

- Siège = unique par voyage et tronçon

**Critères d'acceptation et tests**

- Playwright tactile

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 10 — Réservations et disponibilités

**Statut :** ⚪ Planifiée · **Dépendances :** 08, 09

**Objectifs.** Réservations, blocage temporaire, disponibilité par tronçon.

**Tâches techniques**

- Réservation avec expiration
- Verrous Redis
- Disponibilités en temps réel

**Règles métier**

- Pas de survente (transactions + verrous)

**Critères d'acceptation et tests**

- Tests de concurrence

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 11 — Billetterie et guichet

**Statut :** ⚪ Planifiée · **Dépendances :** 10

**Objectifs.** Vente au guichet, émission et impression des billets, annulations.

**Tâches techniques**

- Interface guichet tactile
- Billet PDF/QR
- Annulation, échange, remboursement

**Règles métier**

- Numérotation unique par compagnie

**Critères d'acceptation et tests**

- Parcours guichet E2E

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 12 — Paiements et Mobile Money

**Statut :** ⚪ Planifiée · **Dépendances :** 11

**Objectifs.** Encaissements multi-moyens et Mobile Money (Orange, Moov, Wave…).

**Tâches techniques**

- Abstraction passerelles
- Webhooks signés et idempotents
- Rapprochement

**Règles métier**

- Un paiement n'est jamais confirmé sans notification vérifiée

**Critères d'acceptation et tests**

- Tests d'idempotence

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 13 — Embarquement et contrôle

**Statut :** ⚪ Planifiée · **Dépendances :** 11

**Objectifs.** Scan des billets, manifeste, contrôle à bord.

**Tâches techniques**

- Scan QR
- Manifeste passagers
- Mode hors ligne partiel

**Règles métier**

- Un billet ne s'embarque qu'une fois

**Critères d'acceptation et tests**

- Double scan refusé

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 14 — Colis et bagages

**Statut :** ⚪ Planifiée · **Dépendances :** 08

**Objectifs.** Enregistrement, suivi et livraison des colis ; bagages voyageurs.

**Tâches techniques**

- Colis + étiquettes
- Suivi par statut
- Bagages et excédents

**Règles métier**

- Code de retrait obligatoire

**Critères d'acceptation et tests**

- Cycle de vie testé

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 15 — Gestion de caisse

**Statut :** ⚪ Planifiée · **Dépendances :** 11, 12

**Objectifs.** Caisses, ouvertures/clôtures, versements, écarts.

**Tâches techniques**

- Sessions de caisse
- Clôture et écarts
- Versements

**Règles métier**

- Une vente exige une caisse ouverte

**Critères d'acceptation et tests**

- Clôture testée

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 16 — Comptabilité et finances

**Statut :** ⚪ Planifiée · **Dépendances :** 15

**Objectifs.** Journaux, recettes/dépenses, exports comptables.

**Tâches techniques**

- Écritures
- Exports
- Rapports financiers

**Règles métier**

- Écritures immuables, correction par contre-passation

**Critères d'acceptation et tests**

- Équilibre débit/crédit

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 17 — Carburant et maintenance

**Statut :** ⚪ Planifiée · **Dépendances :** 05

**Objectifs.** Pleins, consommations, maintenance préventive/corrective.

**Tâches techniques**

- Pleins
- Plans de maintenance
- Coûts

**Règles métier**

- Alerte de surconsommation

**Critères d'acceptation et tests**

- Calculs testés

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 18 — GPS et géolocalisation

**Statut :** ⚪ Planifiée · **Dépendances :** 08

**Objectifs.** Positions des véhicules, ETA, historique de trajets.

**Tâches techniques**

- Ingestion positions
- Carte temps réel
- ETA

**Règles métier**

- Positions rattachées au tenant

**Critères d'acceptation et tests**

- Charge testée

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 19 — CRM et fidélisation

**Statut :** ⚪ Planifiée · **Dépendances :** 11

**Objectifs.** Fichier clients, fidélité, campagnes.

**Tâches techniques**

- Clients
- Points
- Promotions

**Règles métier**

- Consentement marketing explicite

**Critères d'acceptation et tests**

- Règles de points testées

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 20 — Notifications SMS, WhatsApp et e-mails

**Statut :** ⚪ Planifiée · **Dépendances :** 02

**Objectifs.** Notifications multicanales, modèles, file d'attente.

**Tâches techniques**

- Canaux
- Modèles
- Préférences

**Règles métier**

- Envois via Horizon, réessais bornés

**Critères d'acceptation et tests**

- Fakes de canaux

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 21 — Comparateur public intercompagnies

**Statut :** ⚪ Planifiée · **Dépendances :** 10

**Objectifs.** Recherche et réservation publique de trajets entre compagnies.

**Tâches techniques**

- Recherche
- Comparaison
- Réservation en ligne

**Règles métier**

- Seules les compagnies actives et consentantes apparaissent

**Critères d'acceptation et tests**

- Parcours public E2E

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 22 — Espace voyageur

**Statut :** ⚪ Planifiée · **Dépendances :** 21

**Objectifs.** Compte voyageur : billets, historique, colis, fidélité.

**Tâches techniques**

- Compte
- Billets
- Suivi colis

**Règles métier**

- Un voyageur ne voit que ses données

**Critères d'acceptation et tests**

- Isolation testée

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 23 — Application chauffeur

**Statut :** ⚪ Planifiée · **Dépendances :** 08, 13

**Objectifs.** Application mobile chauffeurs/contrôleurs.

**Tâches techniques**

- Feuille de route
- Contrôle
- Incidents

**Règles métier**

- Accès limité au voyage affecté

**Critères d'acceptation et tests**

- Parcours mobile

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 24 — PWA et mode hors connexion

**Statut :** ⚪ Planifiée · **Dépendances :** 11, 23

**Objectifs.** Installation PWA, cache, synchronisation différée.

**Tâches techniques**

- Service worker
- File de synchronisation
- Résolution de conflits

**Règles métier**

- Aucune double vente lors de la resynchronisation

**Critères d'acceptation et tests**

- Tests hors ligne

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 25 — Business Intelligence

**Statut :** ⚪ Planifiée · **Dépendances :** 16

**Objectifs.** Tableaux de bord réels (remplace la démo), exports.

**Tâches techniques**

- Indicateurs agrégés
- Graphiques
- Exports

**Règles métier**

- Indicateurs calculés côté serveur, isolés par tenant

**Critères d'acceptation et tests**

- Cohérence des agrégats

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 26 — Abonnements et monétisation

**Statut :** ⚪ Planifiée · **Dépendances :** 03

**Objectifs.** Plans, abonnements, quotas, facturation SaaS.

**Tâches techniques**

- Plans et quotas
- Facturation
- Relances

**Règles métier**

- Dépassement de quota bloquant ou facturé selon le plan

**Critères d'acceptation et tests**

- Cycle d'abonnement testé

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 27 — API et intégrations partenaires

**Statut :** ⚪ Planifiée · **Dépendances :** 02

**Objectifs.** API publique v1 documentée, clés partenaires, webhooks.

**Tâches techniques**

- OpenAPI
- Clés et scopes
- Webhooks

**Règles métier**

- API versionnée /api/v1, rétrocompatible

**Critères d'acceptation et tests**

- Contrats d'API testés

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 28 — Audit global et optimisation

**Statut :** ⚪ Planifiée · **Dépendances :** toutes

**Objectifs.** Audit sécurité, performance, accessibilité, dette technique.

**Tâches techniques**

- Audit OWASP
- Profilage requêtes
- Accessibilité AA

**Règles métier**

- Aucune vulnérabilité critique ouverte

**Critères d'acceptation et tests**

- Rapport d'audit

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.

## LOOP 29 — Déploiement et production

**Statut :** ⚪ Planifiée · **Dépendances :** 28

**Objectifs.** Mise en production, supervision, sauvegardes, PRA.

**Tâches techniques**

- Infra prod
- Sauvegardes chiffrées
- Supervision et alertes

**Règles métier**

- Restauration testée avant mise en production

**Critères d'acceptation et tests**

- Exercice de restauration

**Historique des corrections :** voir `docs/LOOP_HISTORY.md`.
