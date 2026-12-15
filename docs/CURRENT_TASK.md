# Tâche en cours

**Loop :** 02 — Multi-tenant, rôles et permissions (à démarrer)
**Branche :** `feature/loop-01-authentication-security`

## État

- LOOP 00 validée ; PR #1 verte, fusion dans `main` en attente de validation (KI-007).
- LOOP 01 validée : `make verify` vert en local, CI verte (https://github.com/warrzy/Ecom-TRANS/actions/runs/49565414932). PR #2 empilée sur #1.

## Prochaine loop : LOOP 02 — Multi-tenant, rôles et permissions

- Spatie Permission en mode `teams` (team = compagnie) ; projection de `CompanyRole` vers les rôles Spatie.
- Middleware de résolution du tenant (compagnie active de l'utilisateur, sélecteur de compagnie réel).
- Policies par module ; écrans d'invitation et de gestion des membres (actions déjà prêtes).
- Isolation des jobs, notifications et exports par tenant.
