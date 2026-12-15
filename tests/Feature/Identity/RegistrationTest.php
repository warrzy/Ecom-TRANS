<?php

declare(strict_types=1);

use App\Modules\Identity\Enums\AccountType;
use App\Modules\Identity\Enums\ApplicationStatus;
use App\Modules\Identity\Enums\CompanyRole;
use App\Modules\Identity\Enums\UserStatus;
use App\Modules\Identity\Models\CompanyApplication;
use App\Modules\Identity\Models\CompanyMembership;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Notifications\CompanyApplicationReceived;
use App\Modules\Identity\Notifications\CompanyApplicationReviewed;
use App\Modules\Identity\Notifications\VerifyEmailNotification;
use Illuminate\Support\Facades\Notification;

$traveler = fn (array $overrides = []) => [
    'first_name' => 'Awa', 'last_name' => 'Ouédraogo', 'email' => 'awa@example.com', 'phone' => '', 'phone_country' => 'BF',
    'country_code' => 'BF', 'password' => 'Bonjour-Faso-2026', 'password_confirmation' => 'Bonjour-Faso-2026', 'terms' => true, ...$overrides,
];

it('registers a traveler by e-mail and asks to verify it', function () use ($traveler) {
    Notification::fake();

    $this->post('/inscription', $traveler())->assertRedirect('/email/verification');

    $user = User::where('email', 'awa@example.com')->firstOrFail();
    expect($user->account_type)->toBe(AccountType::Traveler)->and($user->status)->toBe(UserStatus::Active);
    $this->assertAuthenticatedAs($user);
    Notification::assertSentTo($user, VerifyEmailNotification::class);
});

it('registers a traveler with a phone number only and sends a code', function () use ($traveler) {
    $this->post('/inscription', $traveler(['email' => '', 'phone' => '70 12 34 56']))->assertRedirect('/telephone/verification');

    expect(User::first()->phone)->toBe('+22670123456')
        ->and(otpOutbox()->lastCodeFor('+22670123456'))->toMatch('/^\d{6}$/');
});

it('requires an e-mail or a phone number', function () use ($traveler) {
    $this->post('/inscription', $traveler(['email' => '', 'phone' => '']))->assertSessionHasErrors(['email', 'phone']);
});

it('cannot grant itself a privileged role or status', function () use ($traveler) {
    $this->post('/inscription', $traveler([
        'account_type' => 'platform_admin', 'role' => 'owner', 'status' => 'active', 'is_admin' => true,
    ]))->assertRedirect();

    $user = User::firstOrFail();
    expect($user->account_type)->toBe(AccountType::Traveler)
        ->and(CompanyMembership::count())->toBe(0);
});

it('does not reveal whether an e-mail is already registered', function () use ($traveler) {
    identityUser(['email' => 'awa@example.com']);

    $this->post('/inscription', $traveler())->assertSessionHasErrors(['email' => 'Impossible de créer un compte avec ces informations. Si vous avez déjà un compte, connectez-vous ou réinitialisez votre mot de passe.']);
});

it('rejects invalid phone numbers', function () use ($traveler) {
    $this->post('/inscription', $traveler(['phone' => '12345', 'email' => '']))->assertSessionHasErrors('phone');
});

$company = fn (array $overrides = []) => [
    'company_name' => 'Rakieta Express', 'legal_name' => 'Rakieta Express SARL', 'country_code' => 'BF', 'city' => 'Ouagadougou', 'fleet_size' => 25,
    'first_name' => 'Issa', 'last_name' => 'Kaboré', 'email' => 'issa@rakieta.example', 'phone' => '+226 76 00 00 01', 'phone_country' => 'BF',
    'password' => 'Rakieta-Bus-2026', 'password_confirmation' => 'Rakieta-Bus-2026', 'terms' => true, ...$overrides,
];

it('records a company application with a pending manager who cannot log in', function () use ($company) {
    Notification::fake();

    $this->post('/inscription/compagnie', $company())->assertRedirect('/connexion');

    $application = CompanyApplication::with('user')->firstOrFail();
    expect($application->status)->toBe(ApplicationStatus::Pending)
        ->and($application->user->status)->toBe(UserStatus::Pending)
        ->and($application->user->account_type)->toBe(AccountType::CompanyManager);
    $this->assertGuest();
    Notification::assertSentTo($application->user, CompanyApplicationReceived::class);

    $this->post('/connexion', ['identifier' => 'issa@rakieta.example', 'password' => 'Rakieta-Bus-2026']);
    expect(sessionError('identifier'))->toContain('en attente de validation');
    $this->assertGuest();
});

it('lets ECOM TOUCH approve an application: company, owner membership, active account', function () use ($company) {
    Notification::fake();
    $this->post('/inscription/compagnie', $company());
    $application = CompanyApplication::firstOrFail();

    $this->artisan('identity:company-applications', ['--approve' => $application->id])->assertSuccessful();

    $application->refresh();
    $membership = CompanyMembership::firstOrFail();
    expect($application->status)->toBe(ApplicationStatus::Approved)
        ->and($membership->role)->toBe(CompanyRole::Owner)
        ->and($membership->company->name)->toBe('Rakieta Express')
        ->and($application->user->fresh()->status)->toBe(UserStatus::Active);
    Notification::assertSentTo($application->user, CompanyApplicationReviewed::class);

    $this->post('/connexion', ['identifier' => 'issa@rakieta.example', 'password' => 'Rakieta-Bus-2026'])->assertRedirect('/espace');
});

it('lets ECOM TOUCH reject an application', function () use ($company) {
    Notification::fake();
    $this->post('/inscription/compagnie', $company());

    $this->artisan('identity:company-applications', ['--reject' => CompanyApplication::first()->id, '--reason' => 'Agrément manquant'])->assertSuccessful();

    expect(CompanyApplication::first()->status)->toBe(ApplicationStatus::Rejected)
        ->and(User::first()->status)->toBe(UserStatus::Disabled);
});

it('requires a 2FA enrolment for company managers before using their space', function () {
    $manager = identityUser(['account_type' => AccountType::CompanyManager]);

    $this->actingAs($manager)->get('/espace')->assertRedirect('/compte/securite');
    $this->get('/compte/securite')->assertOk();
});
