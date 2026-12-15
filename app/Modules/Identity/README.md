# Module Identity

**Statut :** Actif — livré en LOOP 01
**Loop de référence :** LOOP 01 (rôles et permissions : LOOP 02)

Comptes, authentification et sécurité des accès.

## Contenu

| Dossier                                                    | Rôle                                                                                                                                                                                             |
| ---------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------ |
| `Models/`                                                  | `User` (e-mail et/ou téléphone E.164, statut, type de compte, 2FA chiffrée), `UserSession`, `SecurityEvent`, `VerificationCode`, `CompanyMembership`, `CompanyInvitation`, `CompanyApplication`  |
| `Enums/`                                                   | `UserStatus` (pending, active, suspended, disabled), `AccountType` (traveler, company_manager, employee, platform_admin), `CompanyRole`, `SecurityEventType`, `CodePurpose`, `ApplicationStatus` |
| `Actions/Auth`                                             | Connexion (anti-énumération), défi 2FA, déconnexion, demande et application de réinitialisation                                                                                                  |
| `Actions/Registration`                                     | Inscription voyageur, demande de compagnie, validation / refus                                                                                                                                   |
| `Actions/Invitations`                                      | Invitation (e-mail ou SMS), révocation, acceptation (activation au premier accès)                                                                                                                |
| `Actions/TwoFactor`, `Actions/Sessions`, `Actions/Profile` | 2FA, sessions par appareil, profil, téléphone, mot de passe                                                                                                                                      |
| `Support/`                                                 | `PhoneNumbers` (libphonenumber), `TwoFactorAuthenticator` (TOTP + codes de récupération), `SessionTracker`, `SecurityLog` (assaini), `VerificationCodes`, `UserAgent`, `PasswordPolicy`          |
| `Contracts/OtpChannel` + `Otp/`                            | Abstraction SMS/WhatsApp : `null` (production par défaut), `array` (tests), `file` et `mail` (développement)                                                                                     |
| `Http/Middleware`                                          | `TrackUserSession`, `EnsureAccountIsActive`, `RequireTwoFactorEnrollment`, `EnsureAccountType`                                                                                                   |
| `Console/`                                                 | `identity:company-applications` (validation des compagnies en attendant la LOOP 03)                                                                                                              |

## Règles

- Aucun champ de la requête ne peut fixer le type de compte, le statut ou un rôle.
- Sans fournisseur SMS configuré, aucun envoi n'est simulé en production (`NullOtpChannel`).
- Les tables `company_memberships` et `company_invitations` sont transverses (non soumises au scope tenant) et toujours interrogées explicitement par utilisateur ou compagnie.

Voir `docs/ARCHITECTURE.md` et `docs/SECURITY.md`.
