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
| KI-007 | En attente  | La fusion de la PR #1 (LOOP 00) dans `main` a été bloquée par le mode automatique de l'environnement Claude. La branche LOOP 01 est basée sur la branche LOOP 00 à jour.   | Fusion à valider par le propriétaire du dépôt.      |
| KI-008 | Fonctionnel | Aucun fournisseur SMS/WhatsApp branché : en production, vérification du téléphone, réinitialisation par SMS et invitations par SMS sont indisponibles (message explicite). | Brancher un fournisseur via `OtpChannel` (LOOP 20). |
| KI-009 | Fonctionnel | Validation des compagnies uniquement en ligne de commande (`identity:company-applications`).                                                                               | Interface en LOOP 03.                               |
| KI-010 | Fonctionnel | Pas encore d'écran pour inviter ou révoquer des employés (actions `InviteEmployee` / `RevokeInvitation` disponibles et testées).                                           | Interface dans l'espace compagnie (LOOP 02/04).     |
| KI-011 | Mineur      | Langue « English » proposée dans le profil mais interface uniquement en français.                                                                                          | Libellé « bientôt » ; traductions ultérieures.      |
