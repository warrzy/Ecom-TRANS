# Tâche en cours

**Loop :** 01 — Authentification et sécurité (implémentée, validation CI)
**Branche :** `feature/loop-01-authentication-security`

## État

- LOOP 00 validée ; PR #1 verte, fusion dans `main` en attente de validation (KI-007).
- LOOP 01 implémentée ; `make verify` vert en local. PR LOOP 01 ouverte vers `main`.

## Prochaine loop : LOOP 02 — Multi-tenant, rôles et permissions

- Spatie Permission en mode `teams` (team = compagnie) ; projection de `CompanyRole` vers les rôles Spatie.
- Middleware de résolution du tenant (compagnie active de l'utilisateur, sélecteur de compagnie réel).
- Policies par module ; écrans d'invitation et de gestion des membres (actions déjà prêtes).
- Isolation des jobs, notifications et exports par tenant.
