<?php

declare(strict_types=1);

use App\Modules\Identity\Actions\Auth\RequestPasswordReset;
use App\Modules\Identity\Models\UserSession;
use App\Modules\Identity\Notifications\ResetPasswordNotification;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

const NEW_PASSWORD = 'Nouveau-Passw0rd-2026';

it('sends a reset link by e-mail with a neutral answer', function () {
    Notification::fake();
    $user = identityUser(['email' => 'awa@example.com']);

    $this->post('/mot-de-passe/oublie', ['identifier' => 'awa@example.com'])->assertSessionHas('status', RequestPasswordReset::NEUTRAL_MESSAGE);

    Notification::assertSentTo($user, ResetPasswordNotification::class);
});

it('answers identically for unknown accounts', function () {
    Notification::fake();

    $this->post('/mot-de-passe/oublie', ['identifier' => 'nobody@example.com'])->assertSessionHas('status', RequestPasswordReset::NEUTRAL_MESSAGE);
    Notification::assertNothingSent();
});

it('resets the password with a valid link, closes every session and refuses reuse', function () {
    Notification::fake();
    $user = identityUser(['email' => 'awa@example.com']);
    UserSession::create(['user_id' => $user->id, 'session_hash' => str_repeat('a', 64), 'last_activity_at' => now()]);
    $this->post('/mot-de-passe/oublie', ['identifier' => 'awa@example.com']);

    $token = null;
    Notification::assertSentTo($user, ResetPasswordNotification::class, function ($n) use (&$token) {
        $token = $n->token;

        return true;
    });

    $payload = ['token' => $token, 'email' => 'awa@example.com', 'password' => NEW_PASSWORD, 'password_confirmation' => NEW_PASSWORD];
    $this->post('/mot-de-passe/reinitialiser', $payload)->assertRedirect('/connexion');

    expect(Hash::check(NEW_PASSWORD, $user->fresh()->password))->toBeTrue()
        ->and(UserSession::whereNull('revoked_at')->count())->toBe(0);

    // Réutilisation du même lien
    $this->post('/mot-de-passe/reinitialiser', [...$payload, 'password' => 'Autre-Passw0rd-1', 'password_confirmation' => 'Autre-Passw0rd-1'])->assertSessionHasErrors('email');
});

it('refuses an expired link', function () {
    Notification::fake();
    $user = identityUser(['email' => 'awa@example.com']);
    $this->post('/mot-de-passe/oublie', ['identifier' => 'awa@example.com']);
    $token = null;
    Notification::assertSentTo($user, ResetPasswordNotification::class, function ($n) use (&$token) {
        $token = $n->token;

        return true;
    });

    $this->travel(61)->minutes();

    $this->post('/mot-de-passe/reinitialiser', ['token' => $token, 'email' => 'awa@example.com', 'password' => NEW_PASSWORD, 'password_confirmation' => NEW_PASSWORD])
        ->assertSessionHasErrors('email');
    expect(Hash::check(TEST_PASSWORD, $user->fresh()->password))->toBeTrue();
});

it('resets the password with an SMS code', function () {
    $user = identityUser(['phone' => '+22670123456']);

    $this->post('/mot-de-passe/oublie', ['identifier' => '70 12 34 56'])->assertRedirect('/mot-de-passe/code?phone=70%2012%2034%2056');
    $code = otpOutbox()->lastCodeFor('+22670123456');
    expect($code)->toMatch('/^\d{6}$/');

    $this->post('/mot-de-passe/reinitialiser', ['phone' => '70 12 34 56', 'code' => '999999', 'password' => NEW_PASSWORD, 'password_confirmation' => NEW_PASSWORD])->assertSessionHasErrors('code');
    $this->post('/mot-de-passe/reinitialiser', ['phone' => '70 12 34 56', 'code' => $code, 'password' => NEW_PASSWORD, 'password_confirmation' => NEW_PASSWORD])->assertRedirect('/connexion');

    expect(Hash::check(NEW_PASSWORD, $user->fresh()->password))->toBeTrue();
    // Code à usage unique
    $this->post('/mot-de-passe/reinitialiser', ['phone' => '70 12 34 56', 'code' => $code, 'password' => 'Autre-Passw0rd-1', 'password_confirmation' => 'Autre-Passw0rd-1'])->assertSessionHasErrors('code');
});

it('enforces the password policy', function (string $password) {
    Notification::fake();
    identityUser(['email' => 'awa@example.com']);

    $this->post('/mot-de-passe/reinitialiser', ['token' => 'x', 'email' => 'awa@example.com', 'password' => $password, 'password_confirmation' => $password])->assertSessionHasErrors('password');
})->with(['court1A', 'toutenminuscule1', 'TOUTENMAJUSCULE1', 'SansChiffreIci']);
