# Administration centrale SaaS (ECOM TOUCH)

Statut LOOP 02 : **socle développé** (`/super-admin`) ; la gestion complète relève de la LOOP 03.

## Principes

- Comptes de plateforme : `users.platform_role` (super administrateur SaaS, administrateur plateforme, support technique, responsable commercial, responsable facturation, auditeur), 2FA obligatoire.
- **Aucun accès automatique aux données métier des compagnies.** Le support n'y accède que par un accès accordé par la compagnie : temporaire (72 h max), motivé, en lecture seule, journalisé côté compagnie et côté plateforme.
- Écrans filtrés par permission `platform.*` (navigation dynamique).

## Écrans

| Écran | Permission | Statut |
| --- | --- | --- |
| Tableau de bord (comptages : compagnies par statut, demandes en attente, comptes) | rôle de plateforme | développé |
| Compagnies (identité, pays, effectif, statut) | `platform.companies.view` | développé (consultation) |
| Demandes d'inscription | `platform.applications.view` | développé (consultation) ; validation en LOOP 03 (commande `identity:company-applications` en attendant) |
| E-mails (SMTP, test, journal, MailerLite) | `platform.mail.administer` | développé |
| Journal de la plateforme | `platform.audit.view` | développé |
| Utilisateurs, abonnements, facturation, support, statistiques, configuration | `platform.*` | planifié (LOOP 03) |
