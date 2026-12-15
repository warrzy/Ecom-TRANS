<?php

declare(strict_types=1);

use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Models\SecurityEvent;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\TwoFactorAuthenticator;
use Illuminate\Support\Facades\RateLimiter;

function userWithTwoFactor(): array
{
    $engine = app(TwoFactorAuthenticator::class);
    $secret = $engine->generateSecret();
    $codes = $engine->generateRecoveryCodes();
    $user = identityUser(['email' => 'mfa@example.com']);
    $user->forceFill(['two_factor_secret' => $secret, 'two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => $codes['hashed']])->save();

    return [$user->fresh(), $secret, $codes['plain']];
}

beforeEach(function () {
    RateLimiter::clear('auth|127.0.0.1');
    [$this->user, $this->secret, $this->recovery] = userWithTwoFactor();
    $this->post('/connexion', ['identifier' => 'mfa@example.com', 'password' => TEST_PASSWORD])->assertRedirect('/double-authentification');
    $this->assertGuest();
});

it('asks for the second factor before logging in', function () {
    sameBrowser($this)->get('/double-authentification')->assertOk()->assertInertia(fn ($p) => $p->component('auth/TwoFactorChallenge'));
});

it('rejects an invalid TOTP code', function () {
    sameBrowser($this)->post('/double-authentification', ['code' => '000000'])->assertSessionHasErrors('code');
    $this->assertGuest();
    expect(SecurityEvent::where('type', SecurityEventType::TwoFactorChallengeFailed)->exists())->toBeTrue();
});

it('logs in with a valid TOTP code and refuses its replay', function () {
    $code = totp($this->secret);
    sameBrowser($this)->post('/double-authentification', ['code' => $code])->assertRedirect('/espace');
    $this->assertAuthenticatedAs($this->user);

    // Rejouer le même code lors d'une nouvelle connexion est refusé.
    sameBrowser($this)->post('/deconnexion');
    $this->post('/connexion', ['identifier' => 'mfa@example.com', 'password' => TEST_PASSWORD]);
    sameBrowser($this)->post('/double-authentification', ['code' => $code])->assertSessionHasErrors('code');
});

it('accepts a recovery code only once', function () {
    $code = $this->recovery[0];
    sameBrowser($this)->post('/double-authentification', ['recovery_code' => strtolower($code)])->assertRedirect('/espace');
    expect(User::find($this->user->id)->two_factor_recovery_codes)->toHaveCount(7);

    sameBrowser($this)->post('/deconnexion');
    $this->post('/connexion', ['identifier' => 'mfa@example.com', 'password' => TEST_PASSWORD]);
    sameBrowser($this)->post('/double-authentification', ['recovery_code' => $code])
        ->assertSessionHasErrors(['recovery_code' => 'Code de récupération invalide ou déjà utilisé.']);
    $this->assertGuest();
});

it('expires the pending challenge', function () {
    $this->travel(11)->minutes();
    sameBrowser($this)->post('/double-authentification', ['code' => totp($this->secret)])->assertRedirect('/connexion');
    $this->assertGuest();
});

it('limits second-factor attempts', function () {
    foreach (range(1, 5) as $i) {
        sameBrowser($this)->post('/double-authentification', ['code' => '00000'.$i]);
    }

    sameBrowser($this)->post('/double-authentification', ['code' => totp($this->secret)]);
    expect(sessionError('code'))->toContain('Trop de tentatives');
    $this->assertGuest();
});
