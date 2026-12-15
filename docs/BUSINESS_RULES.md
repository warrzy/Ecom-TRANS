# Règles métier

Règles **en vigueur** (implémentées et testées) puis règles **validées pour les loops à venir**.

## En vigueur (LOOP 00)

| ID     | Règle                                                                                             | Implémentation / test                                                 |
| ------ | ------------------------------------------------------------------------------------------------- | --------------------------------------------------------------------- |
| BR-001 | Les montants sont des entiers en XOF (pas de centimes) ; affichage « 1 250 000 FCFA ».            | `Core\Support\Money`, `lib/format.ts` — `MoneyTest`, `format.test.ts` |
| BR-002 | Pays supportés : BF, ML, NE, BJ, TG, CI, tous en XOF, chacun avec fuseau et indicatif.            | `Core\Enums\Country` — `CountryTest`                                  |
| BR-003 | Toute donnée appartenant à une compagnie est invisible des autres compagnies.                     | `BelongsToTenant` — `TenantIsolationTest`                             |
| BR-004 | Sans compagnie active, aucune donnée tenant n'est lisible ni créable.                             | `TenantScope` — `TenantIsolationTest`                                 |
| BR-005 | Un enregistrement ne peut pas changer de compagnie.                                               | `BelongsToTenant::updating`                                           |
| BR-006 | Une compagnie a un statut : active, suspendue, archivée ; suppression logique.                    | `CompanyStatus`, `SoftDeletes` — `CompanyTest`                        |
| BR-007 | Les données de démonstration sont toujours signalées comme telles et indisponibles en production. | `config/ecomtrans.php`, `EnsureDemoModeEnabled` — `DemoDashboardTest` |
| BR-008 | Le taux de remplissage = places vendues / places offertes.                                        | `DemoDataset::kpis()`                                                 |

| BR-009 | Connexion par e-mail ou téléphone ; numéros stockés en E.164 pour BF, ML, NE, BJ, TG, CI, SN, FR. | `PhoneNumbers` — `PhoneNumbersTest`, `LoginTest` |
| BR-010 | Seul un compte « actif » peut se connecter ; « en attente », « suspendu » et « désactivé » sont refusés. | `UserStatus`, `AttemptLogin` — `LoginTest` |
| BR-011 | Un voyageur s'inscrit librement ; une compagnie passe par une demande validée par ECOM TOUCH. | `RegisterTraveler`, `SubmitCompanyApplication`, `ReviewCompanyApplication` — `RegistrationTest` |
| BR-012 | Personne ne peut s'attribuer un rôle ou un type de compte privilégié. | `RegisterTravelerRequest` — `RegistrationTest` |
| BR-013 | Seuls le propriétaire et le directeur d'une compagnie invitent ; le rôle propriétaire n'est jamais attribué par invitation. | `InviteEmployee` — `InvitationTest` |
| BR-014 | Une invitation expire (7 jours), peut être révoquée et ne sert qu'une fois. | `CompanyInvitation::state()` — `InvitationTest` |
| BR-015 | La double authentification est obligatoire pour les responsables de compagnie et l'administration. | `RequireTwoFactorEnrollment` — `RegistrationTest`, `AccountTest` |
| BR-016 | Un changement de mot de passe déconnecte les autres appareils ; une réinitialisation les déconnecte tous. | `UpdatePassword`, `ResetPassword` — `AccountTest`, `PasswordResetTest` |

## Validées pour la suite (à implémenter)

- Un siège est vendu au plus une fois par voyage et par tronçon (LOOP 10).
- Une vente exige une session de caisse ouverte (LOOP 15).
- Un billet ne peut être embarqué qu'une fois (LOOP 13).
- Un paiement Mobile Money n'est confirmé que sur notification vérifiée et idempotente (LOOP 12).
- Un véhicule aux documents expirés ou un chauffeur au permis invalide n'est pas affectable (LOOP 05/06).
- Écritures comptables immuables ; correction par contre-passation (LOOP 16).
