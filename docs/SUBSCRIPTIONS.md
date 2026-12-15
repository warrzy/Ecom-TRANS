# Abonnements et paiements SaaS

Statut : **planifié** (LOOP 03 pour l'administration, LOOP 27 pour la facturation complète). Aucun écran d'abonnement n'est ouvert ; les permissions `subscription.*` existent mais ne donnent accès à aucun module.

## Modèle prévu

- **Plans** : essai (durée limitée), mensuel, annuel ; options payantes.
- **Quotas par plan** : véhicules, agences, utilisateurs, guichets, modules activés, volume de notifications (SMS/e-mails).
- **Cycle de vie** : essai → actif → renouvellement → en retard (période de grâce) → suspendu → réactivé ; résiliation.
- **Facturation** : factures numérotées, en XOF (entiers), envoi par e-mail (modèles prévus dans EMAIL_ARCHITECTURE.md).
- **Moyens de paiement** : Orange Money, Moov Money, Wave, carte bancaire, virement.

## Séparations obligatoires

| Séparation | Raison |
| --- | --- |
| Paiements SaaS (la compagnie paie ECOM TOUCH) ≠ paiements billets (le voyageur paie la compagnie) | comptabilités, flux et responsabilités distincts ; tables, comptes marchands et journaux séparés |
| Permissions utilisateur ≠ droits d'abonnement | une permission dit **qui** peut agir ; l'abonnement dit **quels modules et quotas** la compagnie possède. Les deux contrôles sont cumulés : une permission ne débloque jamais un module non souscrit |

## Relations préparées

`Company` est le point d'ancrage (tenant). Les tables `plans`, `subscriptions`, `subscription_items`, `invoices`, `saas_payments` seront rattachées à `companies` ; les paiements billets (`payments`, module Payments) resteront rattachés aux ventes de la compagnie.
