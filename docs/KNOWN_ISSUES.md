# Problèmes connus et blocages

| ID     | Gravité             | Description                                                                              | Contournement / action                                                                                                                             |
| ------ | ------------------- | ---------------------------------------------------------------------------------------- | -------------------------------------------------------------------------------------------------------------------------------------------------- |
| KI-001 | Externe             | Environnement Claude : `packagist.org`, `repo.packagist.org` bloqués (HTTP 403 proxy).   | `tools/composer-mirror/make-mirror.sh`. Domaines à autoriser pour un fonctionnement standard.                                                      |
| KI-002 | Externe (contourné) | Démon Docker absent et Docker Hub bloqué dans l'environnement Claude.                    | Validation réelle par le job CI `docker` (build, démarrage, santé).                                                                                |
| KI-003 | Externe             | `cdn.playwright.dev` bloqué.                                                             | Navigateurs préinstallés `/opt/pw-browsers` ; `@playwright/test` épinglé en 1.63.0.                                                                |
| KI-004 | Mineur              | `composer.lock` : champ `shasum` vide (paquets résolus via miroir GitHub).               | Sans impact (Packagist publie aussi des `shasum` vides pour les zipballs GitHub). Un `composer update` sur une machine avec Packagist le régénère. |
| KI-005 | Résolu              | Workflow CI non exécuté avant publication.                                               | Tous les jobs verts : https://github.com/warrzy/Ecom-TRANS/actions/runs/49515324120                                                                |
| KI-006 | Mineur              | Centre de notifications alimenté par des notifications de démonstration côté navigateur. | Branchement réel en LOOP 20.                                                                                                                       |

Domaines à autoriser pour un environnement complet : `packagist.org`, `repo.packagist.org`, `registry-1.docker.io` (+ `auth.docker.io`, `production.cloudflare.docker.com`), `cdn.playwright.dev`.

## LOOP 01

| ID     | Gravité     | Description                                                                                                                                                                | Contournement / action                              |
| ------ | ----------- | -------------------------------------------------------------------------------------------------------------------------------------------------------------------------- | --------------------------------------------------- |
| KI-007 | Résolu      | Fusion de la PR #1 bloquée lors de la LOOP 01.                                                                                                                             | PR #1 et #2 fusionnées le 15/12/2026 (LOOP 02).     |
| KI-008 | Fonctionnel | Aucun fournisseur SMS/WhatsApp branché : en production, vérification du téléphone, réinitialisation par SMS et invitations par SMS sont indisponibles (message explicite). | Brancher un fournisseur via `OtpChannel` (LOOP 20). |
| KI-009 | Fonctionnel | Validation des compagnies uniquement en ligne de commande (`identity:company-applications`).                                                                               | Interface en LOOP 03.                               |
| KI-010 | Résolu | Écrans d’invitation et de révocation livrés en LOOP 02.C (`/app/invitations`). | — |
| KI-011 | Mineur      | Langue « English » proposée dans le profil mais interface uniquement en français.                                                                                          | Libellé « bientôt » ; traductions ultérieures.      |

## LOOP 02

| ID | Gravité | Description | Contournement / action |
| --- | --- | --- | --- |
| KI-012 | Fonctionnel | Délégation bornée (D-029) : un responsable RH n'invite que vers des fonctions dont il possède toutes les permissions (en pratique aucune fonction opérationnelle). | Invitations par le propriétaire, le directeur général ou l'administrateur compagnie ; ou rôle personnalisé dédié. |
| KI-013 | Mineur | `composer.json` : la description mentionne encore « ECOM TRANS » (modification évitée pour ne pas réécrire `composer.lock` hors Packagist). | À corriger au prochain `composer update` sur une machine avec Packagist. |
| KI-015 | Fonctionnel | `/super-admin` : consultation uniquement (validation des compagnies, suspension, abonnements, SMTP en LOOP 03). | Commande `identity:company-applications`. |
| KI-014 | Préparé | Permissions des modules non développés (billets, colis, caisse…) présentes dans le catalogue mais sans écran. | Activées module par module (LOOP 04 et suivantes). |
