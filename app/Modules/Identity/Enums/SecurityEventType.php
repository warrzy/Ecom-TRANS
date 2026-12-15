<?php

declare(strict_types=1);

namespace App\Modules\Identity\Enums;

enum SecurityEventType: string
{
    case LoginSucceeded = 'login.succeeded';
    case LoginFailed = 'login.failed';
    case LoginBlocked = 'login.blocked';
    case LoginLockout = 'login.lockout';
    case Logout = 'logout';
    case TwoFactorChallengeFailed = 'two_factor.challenge_failed';
    case TwoFactorEnabled = 'two_factor.enabled';
    case TwoFactorDisabled = 'two_factor.disabled';
    case RecoveryCodeUsed = 'two_factor.recovery_code_used';
    case RecoveryCodesRegenerated = 'two_factor.recovery_codes_regenerated';
    case PasswordChanged = 'password.changed';
    case PasswordResetRequested = 'password.reset_requested';
    case PasswordReset = 'password.reset';
    case EmailVerified = 'email.verified';
    case PhoneVerified = 'phone.verified';
    case SessionRevoked = 'session.revoked';
    case OtherSessionsRevoked = 'session.others_revoked';
    case AllSessionsRevoked = 'session.all_revoked';
    case SessionExpired = 'session.expired';
    case AccountRegistered = 'account.registered';
    case AccountStatusChanged = 'account.status_changed';
    case ProfileUpdated = 'profile.updated';
    case InvitationCreated = 'invitation.created';
    case InvitationRevoked = 'invitation.revoked';
    case InvitationAccepted = 'invitation.accepted';
    case CompanyApplicationSubmitted = 'company_application.submitted';
    case CompanyApplicationReviewed = 'company_application.reviewed';

    public function label(): string
    {
        return match ($this) {
            self::LoginSucceeded => 'Connexion réussie',
            self::LoginFailed => 'Échec de connexion',
            self::LoginBlocked => 'Connexion refusée (compte inactif)',
            self::LoginLockout => 'Trop de tentatives de connexion',
            self::Logout => 'Déconnexion',
            self::TwoFactorChallengeFailed => 'Code de double authentification invalide',
            self::TwoFactorEnabled => 'Double authentification activée',
            self::TwoFactorDisabled => 'Double authentification désactivée',
            self::RecoveryCodeUsed => 'Code de récupération utilisé',
            self::RecoveryCodesRegenerated => 'Codes de récupération régénérés',
            self::PasswordChanged => 'Mot de passe modifié',
            self::PasswordResetRequested => 'Réinitialisation demandée',
            self::PasswordReset => 'Mot de passe réinitialisé',
            self::EmailVerified => 'Adresse e-mail vérifiée',
            self::PhoneVerified => 'Téléphone vérifié',
            self::SessionRevoked => 'Session révoquée',
            self::OtherSessionsRevoked => 'Autres sessions déconnectées',
            self::AllSessionsRevoked => 'Toutes les sessions révoquées',
            self::SessionExpired => 'Session expirée (inactivité)',
            self::AccountRegistered => 'Compte créé',
            self::AccountStatusChanged => 'Statut du compte modifié',
            self::ProfileUpdated => 'Profil mis à jour',
            self::InvitationCreated => 'Invitation envoyée',
            self::InvitationRevoked => 'Invitation révoquée',
            self::InvitationAccepted => 'Invitation acceptée',
            self::CompanyApplicationSubmitted => "Demande d'inscription de compagnie",
            self::CompanyApplicationReviewed => 'Demande de compagnie traitée',
        };
    }
}
