<?php

declare(strict_types=1);

use App\Modules\Companies\Models\Company;
use App\Modules\Identity\Actions\Invitations\InviteEmployee;
use App\Modules\Identity\Actions\Invitations\RevokeInvitation;
use App\Modules\Identity\Enums\AccountType;
use App\Modules\Identity\Enums\CompanyRole;
use App\Modules\Identity\Models\CompanyInvitation;
use App\Modules\Identity\Models\CompanyMembership;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Notifications\CompanyInvitationNotification;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->company = Company::factory()->create(['name' => 'Sahel Voyages']);
    $this->owner = identityUser(['account_type' => AccountType::CompanyManager]);
    CompanyMembership::create(['company_id' => $this->company->id, 'user_id' => $this->owner->id, 'role' => CompanyRole::Owner, 'status' => 'active']);
    $this->invite = fn (CompanyRole $role = CompanyRole::Cashier, array $contact = ['email' => 'guichet@example.com']) => app(InviteEmployee::class)->handle($this->company, $this->owner, $role, $contact);
});

$accept = ['first_name' => 'Fatou', 'last_name' => 'Diallo', 'password' => 'Guichet-Sahel-2026', 'password_confirmation' => 'Guichet-Sahel-2026', 'terms' => true];

it('invites an employee by e-mail', function () {
    ['invitation' => $invitation] = ($this->invite)();

    expect($invitation->role)->toBe(CompanyRole::Cashier)->and($invitation->expires_at->isFuture())->toBeTrue();
    Notification::assertSentOnDemand(CompanyInvitationNotification::class);
});

it('invites an employee by phone through the OTP channel', function () {
    ($this->invite)(CompanyRole::Driver, ['phone' => '+22676543210']);

    expect(otpOutbox()->messages[0]['to'])->toBe('+22676543210')
        ->and(otpOutbox()->messages[0]['message'])->toContain('/invitations/');
});

it('refuses to grant the owner role by invitation', function () {
    ($this->invite)(CompanyRole::Owner);
})->throws(InvalidArgumentException::class);

it('refuses invitations from non-managers', function () {
    $cashier = identityUser(['account_type' => AccountType::Employee]);
    CompanyMembership::create(['company_id' => $this->company->id, 'user_id' => $cashier->id, 'role' => CompanyRole::Cashier, 'status' => 'active']);

    app(InviteEmployee::class)->handle($this->company, $cashier, CompanyRole::Manager, ['email' => 'x@example.com']);
})->throws(AuthorizationException::class);

it('activates the account on first access', function () use ($accept) {
    ['token' => $token] = ($this->invite)();

    $this->get("/invitations/{$token}")->assertInertia(fn ($p) => $p->component('auth/AcceptInvitation')->where('state', 'pending')->where('invitation.company', 'Sahel Voyages'));
    $this->post("/invitations/{$token}", $accept)->assertRedirect('/espace');

    $user = User::where('email', 'guichet@example.com')->firstOrFail();
    expect($user->account_type)->toBe(AccountType::Employee)
        ->and($user->email_verified_at)->not->toBeNull()
        ->and(CompanyMembership::where('user_id', $user->id)->first()->role)->toBe(CompanyRole::Cashier)
        ->and(CompanyInvitation::first()->state())->toBe('accepted');
    $this->assertAuthenticatedAs($user);
});

it('refuses an expired invitation', function () use ($accept) {
    ['token' => $token] = ($this->invite)();
    $this->travel(8)->days();

    $this->get("/invitations/{$token}")->assertInertia(fn ($p) => $p->where('state', 'expired')->where('invitation', null));
    $this->post("/invitations/{$token}", $accept)->assertSessionHasErrors('token');
    expect(User::where('email', 'guichet@example.com')->exists())->toBeFalse();
});

it('refuses a revoked invitation', function () use ($accept) {
    ['invitation' => $invitation, 'token' => $token] = ($this->invite)();
    app(RevokeInvitation::class)->handle($invitation, $this->owner);

    $this->post("/invitations/{$token}", $accept)->assertSessionHasErrors(['token' => 'Cette invitation a été révoquée par la compagnie.']);
});

it('refuses to reuse an accepted invitation', function () use ($accept) {
    ['token' => $token] = ($this->invite)();
    $this->post("/invitations/{$token}", $accept);
    $this->post('/deconnexion');
    auth()->logout();

    $this->post("/invitations/{$token}", $accept)->assertSessionHasErrors('token');
});

it('returns a neutral page for unknown tokens', function () {
    $this->get('/invitations/inconnu')->assertInertia(fn ($p) => $p->where('state', 'missing'));
});
