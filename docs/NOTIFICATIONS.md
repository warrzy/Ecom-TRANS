# Notifications

| Canal | Statut | Détail |
| --- | --- | --- |
| E-mail transactionnel | développé | EMAIL_ARCHITECTURE.md, SMTP_CONFIGURATION.md |
| SMS / WhatsApp (codes, invitations) | abstraction développée, fournisseur non branché | `Identity\Contracts\OtpChannel` (pilote `null` en production : message explicite, aucun envoi simulé) |
| E-mail marketing | préparé | MailerLite, consentement explicite |
| Notifications push (mobile, PWA) | planifié (LOOP 20) | FCM/APNs via Capacitor ; Web Push pour la PWA |
| Notifications in-app | démonstration uniquement | centre de notifications du mode démo, branchement réel en LOOP 20 |

Règles communes : mise en file, isolation par compagnie (la compagnie voyage avec le job), anti-doublon, aucune donnée sensible dans les journaux, préférences de l'utilisateur respectées (`preferences.notifications`), aucun envoi réel pendant les tests.
