<?php

declare(strict_types=1);

use App\Modules\Identity\Actions\Auth\AttemptLogin;
use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\SecurityEvent;
use App\Modules\Identity\Models\UserSession;
use Illuminate\Support\Facades\RateLimiter;

beforeEach(fn () => RateLimiter::clear('auth|127.0.0.1'));

it('renders the login page for guests', function () {
    $this->get('/connexion')->assertOk()->assertInertia(fn ($page) => $page->component('auth/Login'));
});

it('logs in with an e-mail address (case-insensitive)', function () {
    $user = identityUser(['email' => 'awa@example.com']);

    $this->post('/connexion', ['identifier' => 'AWA@Example.com', 'password' => TEST_PASSWORD])->assertRedirect('/espace');

    $this->assertAuthenticatedAs($user);
    expect(UserSession::where('user_id', $user->id)->count())->toBe(1)
        ->and($user->fresh()->last_login_at)->not->toBeNull()
        ->and(SecurityEvent::where('type', SecurityEventType::LoginSucceeded)->count())->toBe(1);
});

it('logs in with a phone number in national or international format', function (string $identifier) {
    $user = identityUser(['phone' => '+22670123456']);

    $this->post('/connexion', ['identifier' => $identifier, 'password' => TEST_PASSWORD])->assertRedirect('/espace');
    $this->assertAuthenticatedAs($user);
})->with(['70 12 34 56', '+226 70 12 34 56', '0022670123456']);

it('refuses a wrong password with a generic message', function () {
    identityUser(['email' => 'awa@example.com']);

    $this->post('/connexion', ['identifier' => 'awa@example.com', 'password' => 'Wrong-Passw0rd'])
        ->assertSessionHasErrors(['identifier' => AttemptLogin::GENERIC_ERROR]);
    $this->assertGuest();
    expect(SecurityEvent::where('type', SecurityEventType::LoginFailed)->count())->toBe(1);
});

it('gives the same answer for an unknown account (no enumeration)', function () {
    $this->post('/connexion', ['identifier' => 'nobody@example.com', 'password' => TEST_PASSWORD])
        ->assertSessionHasErrors(['identifier' => AttemptLogin::GENERIC_ERROR]);
    $this->assertGuest();
});

it('redirects a suspended account to the suspension page without logging in', function () {
    identityUser(['email' => 's@example.com', 'status' => UserStatus::Suspended]);

    $this->post('/connexion', ['identifier' => 's@example.com', 'password' => TEST_PASSWORD])->assertRedirect('/compte-suspendu');
    $this->assertGuest();
    $this->get('/compte-suspendu')->assertOk()->assertInertia(fn ($page) => $page->component('auth/AccountSuspended'));
});

it('refuses disabled and pending accounts', function (UserStatus $status, string $message) {
    identityUser(['email' => 'x@example.com', 'status' => $status]);

    $this->post('/connexion', ['identifier' => 'x@example.com', 'password' => TEST_PASSWORD])->assertSessionHasErrors('identifier');
    expect(sessionError('identifier'))->toContain($message);
    $this->assertGuest();
})->with([
    'disabled' => [UserStatus::Disabled, 'désactivé'],
    'pending' => [UserStatus::Pending, 'en attente de validation'],
]);

it('does not reveal the account status when the password is wrong', function () {
    identityUser(['email' => 's@example.com', 'status' => UserStatus::Suspended]);

    $this->post('/connexion', ['identifier' => 's@example.com', 'password' => 'Wrong-Passw0rd'])
        ->assertSessionHasErrors(['identifier' => AttemptLogin::GENERIC_ERROR]);
});

it('locks the identifier after too many attempts', function () {
    identityUser(['email' => 'awa@example.com']);

    foreach (range(1, 5) as $i) {
        $this->post('/connexion', ['identifier' => 'awa@example.com', 'password' => 'Wrong-'.$i.'Passw0rd']);
    }

    $this->post('/connexion', ['identifier' => 'awa@example.com', 'password' => TEST_PASSWORD]);
    expect(sessionError('identifier'))->toContain('Trop de tentatives');
    $this->assertGuest();
    expect(SecurityEvent::where('type', SecurityEventType::LoginLockout)->exists())->toBeTrue();
});

it('rejects bots filling the honeypot field', function () {
    identityUser(['email' => 'awa@example.com']);

    $this->post('/connexion', ['identifier' => 'awa@example.com', 'password' => TEST_PASSWORD, 'website' => 'http://spam'])->assertSessionHasErrors('website');
    $this->assertGuest();
});

it('sets a remember-me cookie when requested', function () {
    identityUser(['email' => 'awa@example.com']);

    $response = $this->post('/connexion', ['identifier' => 'awa@example.com', 'password' => TEST_PASSWORD, 'remember' => true]);

    expect(collect($response->headers->getCookies())->contains(fn ($c) => str_starts_with($c->getName(), 'remember_web_')))->toBeTrue()
        ->and(UserSession::first()->remember)->toBeTrue();
});

it('regenerates the session id on login (fixation protection)', function () {
    identityUser(['email' => 'awa@example.com']);
    $this->get('/connexion');
    $before = session()->getId();

    $this->post('/connexion', ['identifier' => 'awa@example.com', 'password' => TEST_PASSWORD]);

    expect(session()->getId())->not->toBe($before);
});

it('logs out and revokes the device session', function () {
    $user = identityUser();
    $this->actingAs($user)->get('/espace')->assertOk();

    sameBrowser($this)->post('/deconnexion')->assertRedirect('/connexion');

    $this->assertGuest();
    expect(UserSession::where('user_id', $user->id)->whereNull('revoked_at')->count())->toBe(0);
});

it('never stores secrets in the security log', function () {
    identityUser(['email' => 'awa@example.com']);
    $this->post('/connexion', ['identifier' => 'awa@example.com', 'password' => 'Wrong-Passw0rd']);
    $this->post('/connexion', ['identifier' => 'awa@example.com', 'password' => TEST_PASSWORD]);

    $dump = json_encode(SecurityEvent::all()->toArray());
    expect($dump)->not->toContain('Wrong-Passw0rd')->not->toContain(TEST_PASSWORD);
});
