# Rôles et permissions

Statut LOOP 02 : **développé et testé**. Matrice détaillée : [PERMISSIONS_MATRIX.md](PERMISSIONS_MATRIX.md) (générée).

## Modèle

- **Permissions** : `ressource.action` (actions : consulter, créer, modifier, supprimer, valider, annuler, exporter, imprimer, rembourser, administrer). Catalogue : `Companies\Access\PermissionCatalog`.
- **Rôles système** (21, `company_id` NULL, non modifiables) : matrice `Companies\Access\RoleMatrix`, appliquée par `php artisan access:sync` (exécutée par la migration et à chaque déploiement).
- **Rôles personnalisés** : propres à une compagnie (`roles.company_id`), nom technique `c{id}_{aléatoire}`, libellé libre unique dans la compagnie.
- **Attribution** : Spatie Permission en mode « teams » (`company_id`). Chaque collaborateur a une fonction (rôle système obligatoire) et peut recevoir des rôles personnalisés additionnels.
- **Rôles de plateforme** (`users.platform_role`) : super admin SaaS, admin plateforme, support, commercial, facturation, auditeur. Permissions `platform.*` vérifiées par `Gate::before`. **Aucun accès aux données des compagnies** (D-027).

## Garde-fous (`Companies\Support\AccessGuard`)

| Règle | Effet |
| --- | --- |
| Droits par compagnie | les permissions d'une compagnie ne servent jamais dans une autre |
| Pas d'auto-attribution | impossible de modifier ses propres rôles ou son propre statut |
| Délégation bornée | on n'attribue (rôle, rôle personnalisé, invitation) que des permissions que l'on possède ; le propriétaire délègue tout |
| Rôle propriétaire | attribué ou retiré uniquement par un propriétaire ; un non-propriétaire n'agit jamais sur un propriétaire |
| Dernier propriétaire | ne peut être ni rétrogradé, ni suspendu, ni révoqué |
| Rôles système | non modifiables, non supprimables |
| Rôle personnalisé attribué | non supprimable tant qu'il est attribué |

## Accès support exceptionnel

Accordé par la compagnie (`support_access.create`) à un compte ECOM TOUCH ayant `platform.support.access` : rôle Observateur (lecture seule), durée 1 à 72 h, motif obligatoire, journalisé côté compagnie et côté plateforme. Refusé dès l'échéance ; `access:expire-support` (toutes les heures) clôture et retire les rôles. La compagnie peut y mettre fin à tout moment.

## Permissions utilisateur et droits d'abonnement

Les permissions disent **qui** peut agir ; l'abonnement (LOOP 03/27) dira **quels modules** la compagnie a souscrits. Les deux contrôles seront cumulés : une permission ne débloque jamais un module non souscrit. Voir SUBSCRIPTIONS.md.

## Commandes

`php artisan access:sync` · `php artisan access:matrix > docs/PERMISSIONS_MATRIX.md` · `php artisan access:expire-support`
