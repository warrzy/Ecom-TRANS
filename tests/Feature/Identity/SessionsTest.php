<?php

declare(strict_types=1);

use App\Modules\Identity\Actions\SetAccountStatus;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\UserSession;

function otherDevice(int $userId, bool $remember = false): UserSession
{
    return UserSession::create([
        'user_id' => $userId, 'session_hash' => hash('sha256', (string) random_int(1, PHP_INT_MAX)), 'browser' => 'Firefox', 'platform' => 'Android',
        'device' => 'mobile', 'ip_address' => '41.138.0.1', 'remember' => $remember, 'last_activity_at' => now(),
    ]);
}

beforeEach(function () {
    $this->user = identityUser();
    $this->actingAs($this->user)->get('/compte/sessions')->assertOk();
});

it('lists active sessions with device details and the current one', function () {
    otherDevice($this->user->id);

    sameBrowser($this)->get('/compte/sessions')->assertInertia(fn ($p) => $p
        ->component('account/Sessions')
        ->has('sessions', 2)
        ->where('sessions', fn ($s) => collect($s)->where('current', true)->count() === 1 && collect($s)->contains('platform', 'Android'))
        ->has('history'));
});

it('revokes another session, which is then logged out', function () {
    $other = otherDevice($this->user->id);

    sameBrowser($this)->delete("/compte/sessions/{$other->id}")->assertSessionHas('success');

    expect($other->fresh()->revoked_at)->not->toBeNull();
});

it('logs out a request carried by a revoked session', function () {
    $current = UserSession::where('user_id', $this->user->id)->firstOrFail();
    $current->update(['revoked_at' => now()]);

    sameBrowser($this)->get('/espace')->assertRedirect('/connexion');
    $this->assertGuest();
});

it('cannot revoke a session of another user', function () {
    $stranger = identityUser();
    $foreign = otherDevice($stranger->id);

    sameBrowser($this)->delete("/compte/sessions/{$foreign->id}")->assertNotFound();
    expect($foreign->fresh()->revoked_at)->toBeNull();
});

it('disconnects other devices after password confirmation', function () {
    otherDevice($this->user->id, remember: true);
    otherDevice($this->user->id);
    $token = $this->user->remember_token;

    sameBrowser($this)->post('/compte/sessions/autres', ['password' => 'mauvais'])->assertSessionHasErrors('password');
    sameBrowser($this)->post('/compte/sessions/autres', ['password' => TEST_PASSWORD])->assertSessionHas('success');

    expect(UserSession::where('user_id', $this->user->id)->whereNull('revoked_at')->count())->toBe(1)
        ->and($this->user->fresh()->remember_token)->not->toBe($token);
    $this->assertAuthenticated();
});

it('revokes everything, including the current session and API tokens', function () {
    otherDevice($this->user->id);
    $this->user->createToken('mobile');

    sameBrowser($this)->post('/compte/sessions/toutes', ['password' => TEST_PASSWORD])->assertRedirect('/connexion');

    $this->assertGuest();
    expect(UserSession::whereNull('revoked_at')->count())->toBe(0)
        ->and($this->user->tokens()->count())->toBe(0);
});

it('expires a session after the configured inactivity', function () {
    config(['identity.sessions.idle_minutes' => 30]);
    $this->travel(31)->minutes();

    sameBrowser($this)->get('/espace')->assertRedirect('/connexion');
    $this->assertGuest();
});

it('keeps remembered sessions beyond the inactivity timeout', function () {
    UserSession::where('user_id', $this->user->id)->update(['remember' => true]);
    config(['identity.sessions.idle_minutes' => 30]);
    $this->travel(31)->minutes();

    sameBrowser($this)->get('/espace')->assertOk();
});

it('immediately cuts access when the account is suspended', function () {
    app(SetAccountStatus::class)->handle($this->user, UserStatus::Suspended, 'Fraude suspectée');

    sameBrowser($this)->get('/espace')->assertRedirect();
    $this->assertGuest();
    expect(UserSession::where('user_id', $this->user->id)->whereNull('revoked_at')->count())->toBe(0);
});
