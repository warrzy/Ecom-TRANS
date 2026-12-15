# Matrice des permissions

> Document généré par `php artisan access:matrix > docs/PERMISSIONS_MATRIX.md` depuis `app/Modules/Companies/Access` (source unique). Ne pas modifier à la main : un test vérifie qu'il est à jour.

Légende des actions : **C** = Consulter · **Cr** = Créer · **M** = Modifier · **S** = Supprimer · **V** = Valider · **A** = Annuler · **E** = Exporter · **I** = Imprimer · **R** = Rembourser · **Adm** = Administrer.

« Disponible » indique si le module correspondant est développé ; les autres permissions sont préparées et ne donnent accès à aucun écran.

## Rôles de compagnie (21)

| Ressource | Disponible | Propriétaire | Directeur général | Administrateur compagnie | Directeur d'exploitation | Responsable financier | Responsable commercial | Responsable RH | Responsable d'agence | Responsable de gare | Gestionnaire de parc | Responsable maintenance | Comptable | Gestionnaire de colis | Guichetier | Caissier | Contrôleur | Agent d'embarquement | Chauffeur | Convoyeur | Auditeur | Observateur |
| --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- | --- |
| Compagnie (`company`) | oui | Tout | C M | C M | C | C | C | C | C | C | C | C | C | C | C | C | C | C | C | C | C | C |
| Collaborateurs (`members`) | oui | Tout | Tout | Tout | C | C | C | C Cr M E | C | C | — | — | — | — | — | — | — | — | — | — | C E | — |
| Rôles et permissions (`roles`) | oui | Tout | Tout | Tout | — | — | — | C | — | — | — | — | — | — | — | — | — | — | — | — | C | — |
| Journal d'audit (`audit`) | oui | Tout | Tout | Tout | — | C | — | — | — | — | — | — | — | — | — | — | — | — | — | — | Tout | — |
| Accès support (`support_access`) | oui | Tout | Tout | Tout | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — |
| Paramètres (`settings`) | non | Tout | Tout | Tout | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | — | C | C |
| Abonnement (`subscription`) | non | Tout | C | C | — | C | — | — | — | — | — | — | — | — | — | — | — | — | — | — | C | C |
| Agences (`agencies`) | non | Tout | Tout | C | Tout | — | — | — | C | — | — | — | — | — | — | — | — | — | — | — | C | C |
| Gares (`stations`) | non | Tout | Tout | C | Tout | — | — | — | C | C | — | — | — | — | — | — | — | — | — | — | C | C |
| Lignes (`routes`) | non | Tout | Tout | C | Tout | — | C | — | — | — | — | — | — | — | — | — | — | — | — | — | C | C |
| Voyages (`trips`) | non | Tout | Tout | C | Tout | — | C | — | Tout | C M V | C | — | — | C | C | — | C | C | C | C | C | C |
| Embarquement (`boarding`) | non | Tout | Tout | C | Tout | — | — | — | Tout | Tout | — | — | — | — | — | — | Tout | Tout | — | C | C | C |
| Billets (`tickets`) | non | Tout | Tout | C | C E | C R E | Tout | — | Tout | C I | — | — | C E | — | C Cr I | C R | C | C | — | — | C E | C |
| Colis (`parcels`) | non | Tout | Tout | C | Tout | C E | C E | — | Tout | C V | — | — | C E | Tout | C Cr I | — | C | — | — | C V | C E | C |
| Caisse (`cash`) | non | Tout | Tout | C | — | Tout | — | — | C V E | — | — | — | C E | C Cr | C Cr I | C Cr V I | — | — | — | — | C E | C |
| Comptabilité (`accounting`) | non | Tout | Tout | C | — | Tout | — | — | — | — | — | — | Tout | — | — | — | — | — | — | — | C E | C |
| Véhicules (`fleet`) | non | Tout | Tout | C | Tout | — | — | — | — | — | Tout | C M | — | — | — | — | — | — | C | — | C | C |
| Maintenance (`maintenance`) | non | Tout | Tout | C | Tout | — | — | — | — | — | C Cr | Tout | — | — | — | — | — | — | Cr | — | C | C |
| Ressources humaines (`hr`) | non | Tout | Tout | C | — | — | — | Tout | — | — | — | — | — | — | — | — | — | — | — | — | C | C |
| Rapports et statistiques (`reports`) | non | Tout | Tout | C | Tout | Tout | Tout | — | C I | C | C | C | Tout | — | — | — | — | — | — | — | C E | C |

## Voyageur

Le voyageur est un compte client (`account_type = traveler`), sans rôle de compagnie : il n'accède qu'à ses propres données (espace `/voyageur`, LOOP 22).

## Rôles de plateforme ECOM TOUCH

Aucun de ces rôles ne donne accès aux données métier des compagnies (accès support temporaire uniquement, accordé par la compagnie).

| Permission | Super administrateur SaaS | Administrateur plateforme | Support technique | Responsable commercial | Responsable facturation | Auditeur plateforme |
| --- | --- | --- | --- | --- | --- | --- |
| Consulter les compagnies (`platform.companies.view`) | oui | oui | oui | oui | oui | oui |
| Suspendre ou réactiver une compagnie (`platform.companies.administer`) | oui | oui | — | — | — | — |
| Consulter les demandes d'inscription (`platform.applications.view`) | oui | oui | — | oui | — | oui |
| Valider ou refuser une demande d'inscription (`platform.applications.validate`) | oui | oui | — | — | — | — |
| Consulter les comptes utilisateurs (`platform.users.view`) | oui | oui | oui | — | — | oui |
| Suspendre ou réactiver un compte (`platform.users.administer`) | oui | oui | — | — | — | — |
| Consulter les abonnements (`platform.subscriptions.view`) | oui | oui | — | oui | oui | oui |
| Gérer les abonnements (`platform.subscriptions.administer`) | oui | oui | — | — | oui | — |
| Gérer la facturation SaaS (`platform.billing.administer`) | oui | oui | — | — | oui | — |
| Configurer le serveur e-mail (SMTP) (`platform.mail.administer`) | oui | — | — | — | — | — |
| Utiliser un accès support accordé par une compagnie (`platform.support.access`) | oui | oui | oui | — | — | — |
| Consulter le journal d'audit de la plateforme (`platform.audit.view`) | oui | oui | oui | — | — | oui |
| Consulter les statistiques globales (`platform.statistics.view`) | oui | oui | — | oui | oui | oui |
| Configurer la plateforme (`platform.settings.administer`) | oui | — | — | — | — | — |
