<?php

declare(strict_types=1);

use App\Modules\Identity\Http\Controllers\Account;
use App\Modules\Identity\Http\Controllers\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Espaces (LOOP 01.8)
|--------------------------------------------------------------------------
| Public           : /, /feuille-de-route (Core)
| Démonstration    : /demo (Reporting, désactivé en production)
| Invités          : connexion, inscriptions, mot de passe oublié
| Privé            : /espace, /compte/* (auth + compte actif + 2FA si obligatoire)
| Voyageur         : middleware account.type:traveler (pages en LOOP 22)
| Compagnie        : account.type:company_manager,employee (LOOP 04)
| Administration   : account.type:platform_admin (LOOP 03)
*/

Route::middleware('guest')->group(function (): void {
    Route::get('/connexion', Auth\LoginPage::class)->name('login');
    Route::post('/connexion', Auth\Login::class)->middleware('throttle:auth')->name('login.store');

    Route::get('/inscription', Auth\RegisterTravelerPage::class)->name('register');
    Route::post('/inscription', Auth\RegisterTraveler::class)->middleware('throttle:registration')->name('register.store');
    Route::get('/inscription/compagnie', Auth\RegisterCompanyPage::class)->name('register.company');
    Route::post('/inscription/compagnie', Auth\RegisterCompany::class)->middleware('throttle:registration')->name('register.company.store');

    Route::get('/mot-de-passe/oublie', Auth\ForgotPasswordPage::class)->name('password.request');
    Route::post('/mot-de-passe/oublie', Auth\SendPasswordReset::class)->middleware('throttle:password-reset')->name('password.email');
    Route::get('/mot-de-passe/reinitialiser/{token}', Auth\ResetPasswordPage::class)->name('password.reset');
    Route::get('/mot-de-passe/code', Auth\ResetPasswordCodePage::class)->name('password.code');
    Route::post('/mot-de-passe/reinitialiser', Auth\ResetPassword::class)->middleware('throttle:auth')->name('password.update');

    Route::get('/double-authentification', Auth\TwoFactorChallengePage::class)->name('two-factor.challenge');
    Route::post('/double-authentification', Auth\TwoFactorChallenge::class)->middleware('throttle:auth')->name('two-factor.challenge.store');

    Route::get('/compte-suspendu', Auth\AccountSuspendedPage::class)->name('account.suspended');
});

// Page publique : formulaire d'activation pour un invité, ou « rejoindre » pour un compte connecté.
Route::get('/invitations/{token}', Auth\InvitationPage::class)->name('invitations.show');
Route::post('/invitations/{token}', Auth\AcceptInvitation::class)->middleware(['guest', 'throttle:auth'])->name('invitations.accept');

Route::middleware('auth')->group(function (): void {
    Route::post('/deconnexion', Auth\Logout::class)->name('logout');
    Route::post('/invitations/{token}/rejoindre', Auth\JoinCompanyWithInvitation::class)->middleware('throttle:auth')->name('invitations.join');

    Route::get('/email/verification', Auth\VerifyEmailPage::class)->name('verification.notice');
    Route::get('/email/verification/{id}/{hash}', Auth\VerifyEmail::class)->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('/email/verification/renvoyer', Auth\ResendEmailVerification::class)->middleware('throttle:6,1')->name('verification.send');

    Route::get('/telephone/verification', Auth\VerifyPhonePage::class)->name('phone.verification.notice');
    Route::post('/telephone/verification', Auth\VerifyPhone::class)->middleware('throttle:10,1')->name('phone.verification.verify');
    Route::post('/telephone/verification/renvoyer', Auth\ResendPhoneCode::class)->middleware('throttle:3,1')->name('phone.verification.send');

    Route::get('/confirmer-mot-de-passe', Auth\ConfirmPasswordPage::class)->name('password.confirm');
    Route::post('/confirmer-mot-de-passe', Auth\ConfirmPassword::class)->middleware('throttle:auth')->name('password.confirm.store');

    Route::middleware('two-factor.enrolled')->group(function (): void {
        Route::get('/espace', Account\SpaceHome::class)->name('space');

        Route::get('/compte/profil', Account\ProfilePage::class)->name('account.profile');
        Route::put('/compte/profil', Account\UpdateProfile::class)->name('account.profile.update');
        Route::post('/compte/profil/photo', Account\UpdateAvatar::class)->name('account.avatar.update');
        Route::delete('/compte/profil/photo', Account\DeleteAvatar::class)->name('account.avatar.destroy');

        Route::get('/compte/securite', Account\SecurityPage::class)->name('account.security');
        Route::put('/compte/securite/mot-de-passe', Account\UpdatePassword::class)->middleware('throttle:auth')->name('account.password.update');
        Route::post('/compte/securite/double-authentification', Account\EnableTwoFactor::class)->name('account.two-factor.enable');
        Route::post('/compte/securite/double-authentification/confirmer', Account\ConfirmTwoFactor::class)->middleware('throttle:auth')->name('account.two-factor.confirm');
        Route::delete('/compte/securite/double-authentification', Account\DisableTwoFactor::class)->middleware('password.confirm')->name('account.two-factor.disable');
        Route::post('/compte/securite/codes-de-recuperation', Account\RegenerateRecoveryCodes::class)->middleware('password.confirm')->name('account.two-factor.recovery-codes');

        Route::get('/compte/sessions', Account\SessionsPage::class)->name('account.sessions');
        Route::delete('/compte/sessions/{session}', Account\RevokeSession::class)->whereUuid('session')->name('account.sessions.destroy');
        Route::post('/compte/sessions/autres', Account\RevokeOtherSessions::class)->middleware('throttle:auth')->name('account.sessions.others');
        Route::post('/compte/sessions/toutes', Account\RevokeAllSessions::class)->middleware('throttle:auth')->name('account.sessions.all');
    });
});
