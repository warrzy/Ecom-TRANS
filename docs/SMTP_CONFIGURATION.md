# Configuration SMTP (Hostinger)

Statut : **configuration prête, connexion réelle non validée**. Aucun identifiant réel n'est présent dans le dépôt ; aucun test automatisé n'envoie d'e-mail réel. Un test Mailpit ne valide **pas** la connexion au serveur Hostinger.

## Variables

```dotenv
MAIL_MAILER=smtp
MAIL_SCHEME=smtps          # SSL implicite
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_USERNAME=             # adresse de la boîte Hostinger (ex. no-reply@votre-domaine)
MAIL_PASSWORD=             # mot de passe de la boîte (jamais versionné)
MAIL_FROM_ADDRESS=         # identique à MAIL_USERNAME chez Hostinger
MAIL_FROM_NAME="TRANSPRO"
```

Variante STARTTLS : `MAIL_SCHEME=smtp`, `MAIL_PORT=587`.

## Depuis /super-admin (recommandé en production)

`/super-admin/e-mails` (super administrateur, permission `platform.mail.administer`, 2FA obligatoire) :

1. saisir hôte, port, chiffrement, identifiant, mot de passe et expéditeur — stockés **chiffrés** (`platform_settings`, clé `APP_KEY`), prioritaires sur les variables d'environnement ;
2. le mot de passe n'est jamais réaffiché (champ vide = inchangé) et n'apparaît jamais dans le journal d'audit ;
3. « Envoyer un e-mail de test » : envoi immédiat à l'adresse de l'administrateur avec la configuration active ; le résultat réel (succès ou message d'erreur du serveur) est affiché et journalisé ;
4. « Revenir aux variables d'environnement » supprime les réglages enregistrés.

Les workers Horizon appliquent la nouvelle configuration avant chaque job, sans redémarrage.

## Délivrabilité (à faire côté domaine, hors application)

- SPF : inclure `_spf.mail.hostinger.com` ;
- DKIM : activer dans hPanel et publier l'enregistrement fourni ;
- DMARC : `v=DMARC1; p=quarantine; rua=mailto:…` ;
- adresse d'expédition = boîte authentifiée (Hostinger refuse les expéditeurs différents).

## Procédure de validation (première mise en service)

1. Renseigner la configuration (variables ou /super-admin).
2. Envoyer l'e-mail de test vers une boîte Gmail et une boîte Outlook ; vérifier la réception hors indésirables et l'affichage du modèle.
3. Vérifier dans le journal : statut `sent` et identifiant de message.
4. Consigner la date de validation dans PROGRESS.md.
