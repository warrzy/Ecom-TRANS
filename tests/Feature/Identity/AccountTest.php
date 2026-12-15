<?php

declare(strict_types=1);

use App\Modules\Identity\Enums\AccountType;
use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Models\SecurityEvent;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Notifications\VerifyEmailNotification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

$profile = fn (User $u, array $o = []) => [
    'first_name' => $u->first_name, 'last_name' => $u->last_name, 'email' => $u->email, 'phone' => $u->phone, 'phone_country' => 'BF',
    'country_code' => 'BF', 'city' => 'Ouagadougou', 'locale' => 'fr', 'timezone' => 'Africa/Ouagadougou',
    'notifications' => ['email' => true, 'sms' => false, 'whatsapp' => true, 'marketing' => false], 'display' => ['theme' => 'dark', 'density' => 'compact'], ...$o,
];

it('updates the profile and preferences', function () use ($profile) {
    $user = identityUser();

    $this->actingAs($user)->put('/compte/profil', $profile($user, ['first_name' => 'Mariam']))->assertSessionHas('success');

    $user->refresh();
    expect($user->first_name)->toBe('Mariam')
        ->and($user->city)->toBe('Ouagadougou')
        ->and($user->resolvedPreferences()['notifications']['whatsapp'])->toBeTrue()
        ->and($user->resolvedPreferences()['display']['theme'])->toBe('dark')
        ->and(SecurityEvent::where('type', SecurityEventType::ProfileUpdated)->exists())->toBeTrue();
});

it('re-verifies a changed e-mail and phone', function () use ($profile) {
    Notification::fake();
    $user = identityUser();

    $this->actingAs($user)->put('/compte/profil', $profile($user, ['email' => 'nouveau@example.com', 'phone' => '76 11 22 33']));

    $user->refresh();
    expect($user->email_verified_at)->toBeNull()->and($user->phone)->toBe('+22676112233')->and($user->phone_verified_at)->toBeNull();
    Notification::assertSentTo($user, VerifyEmailNotification::class);
    expect(otpOutbox()->lastCodeFor('+22676112233'))->not->toBeNull();
});

it('verifies the phone number with the SMS code', function () {
    $user = identityUser(['phone' => '+22670000001', 'phone_verified_at' => null]);
    $this->actingAs($user)->post('/telephone/verification/renvoyer');
    $code = otpOutbox()->lastCodeFor('+22670000001');

    $this->post('/telephone/verification', ['code' => '000000'])->assertSessionHasErrors('code');
    $this->post('/telephone/verification', ['code' => $code])->assertRedirect('/espace');

    expect($user->fresh()->phone_verified_at)->not->toBeNull();
});

it('uploads and removes a profile photo', function () {
    Storage::fake('public');
    $user = identityUser();

    $this->actingAs($user)->post('/compte/profil/photo', ['avatar' => UploadedFile::fake()->image('moi.jpg', 200, 200)])->assertSessionHas('success');
    $path = $user->fresh()->avatar_path;
    Storage::disk('public')->assertExists($path);

    $this->delete('/compte/profil/photo');
    Storage::disk('public')->assertMissing($path);
    expect($user->fresh()->avatar_path)->toBeNull();
});

it('rejects non-image avatars', function () {
    $this->actingAs(identityUser())->post('/compte/profil/photo', ['avatar' => UploadedFile::fake()->create('virus.php', 10)])->assertSessionHasErrors('avatar');
});

it('changes the password with the current one', function () {
    $user = identityUser();

    $this->actingAs($user)->put('/compte/securite/mot-de-passe', ['current_password' => 'faux', 'password' => 'Nouveau-Passw0rd-1', 'password_confirmation' => 'Nouveau-Passw0rd-1'])
        ->assertSessionHasErrors('current_password');
    $this->put('/compte/securite/mot-de-passe', ['current_password' => TEST_PASSWORD, 'password' => 'Nouveau-Passw0rd-1', 'password_confirmation' => 'Nouveau-Passw0rd-1'])
        ->assertSessionHas('success');

    expect(Hash::check('Nouveau-Passw0rd-1', $user->fresh()->password))->toBeTrue();
});

it('enables two-factor authentication after confirming a code', function () {
    $user = identityUser();
    $this->actingAs($user)->post('/compte/securite/double-authentification');

    $this->get('/compte/securite')->assertInertia(fn ($p) => $p->where('twoFactor.pending', true)->where('twoFactor.qr_image', fn ($v) => str_starts_with($v, 'data:image/svg+xml;base64,')));
    $secret = $user->fresh()->two_factor_secret;

    $this->post('/compte/securite/double-authentification/confirmer', ['code' => '123456'])->assertSessionHasErrors('code');
    $this->post('/compte/securite/double-authentification/confirmer', ['code' => totp($secret)])->assertSessionHas('recoveryCodes');

    expect($user->fresh()->hasTwoFactorEnabled())->toBeTrue();
    $this->get('/compte/securite')->assertInertia(fn ($p) => $p->where('twoFactor.enabled', true)->where('twoFactor.secret', null)->where('twoFactor.qr_image', null));
});

it('requires password confirmation to disable two-factor or regenerate codes', function () {
    $user = identityUser();
    $user->forceFill(['two_factor_secret' => 'JBSWY3DPEHPK3PXP', 'two_factor_confirmed_at' => now(), 'two_factor_recovery_codes' => ['x']])->save();

    $this->actingAs($user)->delete('/compte/securite/double-authentification')->assertRedirect('/confirmer-mot-de-passe');
    $this->post('/confirmer-mot-de-passe', ['password' => TEST_PASSWORD]);
    $this->delete('/compte/securite/double-authentification')->assertSessionHas('success');

    expect($user->fresh()->hasTwoFactorEnabled())->toBeFalse();
});

it('forbids disabling two-factor when it is mandatory', function () {
    $user = identityUser(['account_type' => AccountType::CompanyManager]);
    $user->forceFill(['two_factor_secret' => 'JBSWY3DPEHPK3PXP', 'two_factor_confirmed_at' => now()])->save();

    $this->actingAs($user)->withSession(['auth.password_confirmed_at' => time()])->delete('/compte/securite/double-authentification')->assertSessionHas('error');
    expect($user->fresh()->hasTwoFactorEnabled())->toBeTrue();
});
