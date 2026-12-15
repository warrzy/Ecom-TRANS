# Architecture des e-mails

Statut LOOP 02 : **développé et testé** (modèles, file, journal, anti-doublon, bac à sable, configuration depuis /super-admin). **Connexion réelle au serveur Hostinger : non validée** (voir SMTP_CONFIGURATION.md).

## Chaîne d'envoi

1. Une Action métier appelle `$user->notify(new …Notification)` (ou `Notification::route('mail', …)`).
2. Toute notification transactionnelle étend `Notifications\Mail\TransproMailNotification` (ou utilise le trait `TagsTransproMail`) : elle est **mise en file** (`ShouldQueue`, Redis/Horizon), 3 tentatives espacées de 1, 5 et 15 minutes, et porte des en-têtes internes (modèle, clé anti-doublon, compagnie).
3. Le job emporte la compagnie active (isolation des files, MULTITENANCY.md).
4. `RecordOutgoingMail` (événement `MessageSending`) retire les en-têtes internes, refuse un doublon (même clé envoyée dans les 10 dernières minutes → statut `suppressed`, l'envoi est annulé) et crée l'entrée du journal ; `MessageSent` la passe à `sent`.
5. Échec définitif après les tentatives : entrée `failed` avec le message d'erreur (tronqué, sans contenu).

## Journal (`email_logs`)

Modèle, destinataire (masqué à l'affichage), objet, statut, clé anti-doublon, identifiant de message, pilote, compagnie. **Jamais le contenu** ni un lien d'invitation ou de réinitialisation. Consultable dans `/super-admin/e-mails` (permission `platform.mail.administer`).

## Modèles

HTML responsive aux couleurs TRANSPRO (`resources/views/vendor/mail`, thème `transpro` : primaire #047857, nuit #0F172A, en-tête « TRANS**PRO** — par ECOM TOUCH », pied de page de sécurité), version texte, entièrement en français.

| Modèle (`template`) | Déclencheur | Statut |
| --- | --- | --- |
| `account.welcome` | inscription voyageur | développé |
| `account.verify_email` | vérification d'adresse | développé |
| `account.password_reset` | mot de passe oublié | développé |
| `company.application_received` | confirmation d'inscription d'une compagnie | développé |
| `company.approved` / `company.rejected` | validation ou refus par ECOM TOUCH | développé |
| `member.invitation` | invitation, relance (nouvelle clé à chaque relance) | développé |
| `account.activated` | activation au premier accès par invitation | développé |
| `member.suspended` / `member.reactivated` / `member.revoked` | statut d'appartenance | développé |
| `member.permissions_changed` | gain ou perte de droits sensibles (administration, finances, accès support) | développé |
| `platform.smtp_test` | bouton de test /super-admin | développé |
| billets, réservations, reçus, factures, colis, abonnements, alertes de paiement | modules concernés | planifié (LOOP 09 à 27) |

## Bac à sable

`MAIL_SANDBOX=true` et `MAIL_SANDBOX_TO=recette@…` : tous les e-mails partent vers cette seule adresse (recette, démonstration). Signalé en permanence dans /super-admin.

## Environnements

| Environnement | Pilote | Envoi réel |
| --- | --- | --- |
| Tests (Pest, CI) | `array` | jamais |
| Développement local / Docker | SMTP Mailpit (`localhost:8025`) | jamais (capturé) |
| Recette | SMTP Hostinger + bac à sable | vers l'adresse de recette |
| Production | SMTP Hostinger | oui |

## Marketing (MailerLite)

Séparé du transactionnel : `Notifications\Marketing\MarketingAudience` (`MailerLiteAudience` si `MAILERLITE_API_KEY`, sinon `NullMarketingAudience` qui n'envoie rien). Seuls les comptes ayant consenti (`preferences.notifications.marketing`) seront synchronisés (branchement prévu en LOOP 20). Statut : **préparé**.
