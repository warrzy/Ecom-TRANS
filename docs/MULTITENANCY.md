# Multi-tenant — isolation des compagnies

Statut LOOP 02 : **développé et testé** (sauf mention contraire).

## Principe

Base partagée, colonne `company_id` (D-003). Une seule source décide de la compagnie courante : `Companies\Support\ActiveCompany`. Elle alimente :

- le `TenantContext` (filtre Eloquent `BelongsToTenant`, sécurisé par défaut : sans compagnie, aucune ligne) ;
- l'équipe Spatie (`setPermissionsTeamId`) : les rôles et permissions visibles sont ceux de la compagnie active uniquement.

## Appartenances

Un utilisateur peut appartenir à plusieurs compagnies avec des rôles différents (`company_memberships`, unique par couple compagnie/utilisateur).

| Champ | Rôle |
| --- | --- |
| `role` | fonction principale (rôle système le plus élevé), pour l'affichage |
| `status` | `active`, `suspended`, `revoked` (révocation définitive : rôles retirés) |
| `kind` | `member` (collaborateur) ou `support` (accès ECOM TOUCH temporaire) |
| `expires_at` | échéance (accès support) |
| `suspended_at`, `revoked_at`, `status_reason` | historique du statut |
| `last_active_at` | dernière utilisation (ordre du sélecteur) |

Une appartenance n'est **utilisable** que si elle est active, non expirée et que la compagnie est active. Le journal d'audit trace chaque changement (`member.*`).

## Compagnie active

Résolution à chaque requête (middleware `ResolveActiveCompany`, groupe web) :

1. en-tête `X-Company: <uuid>` (clients API/mobiles) — une compagnie demandée et non autorisée n'est **jamais** remplacée par une autre ;
2. sinon le choix en session, puis la dernière compagnie mémorisée (`users.current_company_id`) ;
3. sinon la première appartenance utilisable (la plus récemment utilisée).

Changement : `POST /compagnies/{uuid}/activer` → contrôle de l'appartenance, régénération de l'identifiant de session, mémorisation, journal `company.switched`, permissions et menus recalculés dès la réponse (Inertia partage `tenancy.active`, `tenancy.companies`, `tenancy.permissions`).

Utilisateur sans compagnie : l'espace personnel reste accessible ; toute route métier est refusée.

## Refus par défaut

Toute route métier porte le middleware `company` (`EnsureActiveCompany`) : sans compagnie valide → redirection vers `/compagnies` (web) ou `403 {"code": "company_required"}` (JSON). Les permissions s'ajoutent par `can:<ressource.action>`.

## Couverture de l'isolation

| Canal | Mécanisme | Statut |
| --- | --- | --- |
| SQL / Eloquent | `BelongsToTenant` + `TenantScope` (« 1 = 0 » sans compagnie) ; création et transfert inter-compagnies refusés | testé |
| Permissions | équipes Spatie (`company_id` dans `model_has_roles`) ; `AccessGuard::permissionsOf` calcule les droits par compagnie en base | testé |
| API | même middleware ; en-tête `X-Company` ; jetons Sanctum en LOOP 02.D | partiel |
| Cache / Redis | `TenantContext::key()` (`tenant:{id}:…`) ; clé de menu par utilisateur invalidée au changement | testé |
| Files d'attente, notifications, exports en file | `company_id` injecté dans chaque payload ; le job s'exécute dans cette compagnie puis restaure le contexte précédent | testé |
| Fichiers | `TenantContext::storagePath()` (`tenants/{id}/…`), disque local non servi publiquement | testé |
| Journal d'audit | `AuditLog` filtré par compagnie ; événements de plateforme lisibles en mode landlord uniquement ; append-only | testé |
| Statistiques, recherche globale, webhooks | s'appuieront sur `TenantContext` (aucune de ces fonctions n'existe encore) | préparé |
| Données hors ligne | cloisonnement IndexedDB par compagnie : voir OFFLINE_STRATEGY.md | planifié (LOOP 24) |

## Mode landlord

`TenantContext::runAsLandlord()` lève le filtre (administration centrale, commandes de maintenance). À réserver au code de plateforme, jamais à une route de compagnie.
