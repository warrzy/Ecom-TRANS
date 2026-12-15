<?php

declare(strict_types=1);

use App\Modules\Audit\Models\AuditLog;
use App\Modules\Companies\Actions\Members\AssignMemberRoles;
use App\Modules\Companies\Actions\Members\ChangeMembershipStatus;
use App\Modules\Companies\Models\Role;
use App\Modules\Companies\Notifications\MembershipStatusChanged;
use App\Modules\Companies\Notifications\SensitivePermissionsChanged;
use App\Modules\Identity\Enums\AccountType;
use App\Modules\Identity\Enums\CompanyRole;
use App\Modules\Identity\Enums\MembershipStatus;
use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\CompanyInvitation;
use App\Modules\Identity\Notifications\CompanyInvitationNotification;
use App\Modules\Identity\Notifications\WelcomeNotification;
use App\Modules\Notifications\Marketing\MailerLiteAudience;
use App\Modules\Notifications\Marketing\MarketingAudience;
use App\Modules\Notifications\Marketing\NullMarketingAudience;
use App\Modules\Notifications\Models\EmailLog;
use App\Modules\Notifications\Support\MailConfiguration;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;

function sentMessages(): array
{
    return app('mailer')->getSymfonyTransport()->messages()->all();
}

it('renders every transactional template with the TRANSPRO identity, in French', function () {
    $company = company();
    $user = member($company, CompanyRole::Cashier);
    $invitation = CompanyInvitation::query()->create(['company_id' => $company->id, 'email' => 'x@example.test', 'role' => CompanyRole::Driver, 'token_hash' => str_repeat('a', 64), 'expires_at' => now()->addDays(7)]);

    $notifications = [
        new WelcomeNotification,
        new WelcomeNotification('activation', 'Sahel Express'),
        new CompanyInvitationNotification($invitation, 'https://transpro.test/invitations/x'),
        new MembershipStatusChanged(membership($company, $user), MembershipStatus::Suspended),
        new MembershipStatusChanged(membership($company, $user), MembershipStatus::Active),
        new MembershipStatusChanged(membership($company, $user), MembershipStatus::Revoked),
        new SensitivePermissionsChanged(membership($company, $user), 'Awa Ouédraogo'),
    ];

    foreach ($notifications as $notification) {
        expect($notification)->toBeInstanceOf(ShouldQueue::class);
        $html = (string) $notification->toMail($user)->render();
        expect($html)->toContain('brand-trans')->toContain('par ECOM TOUCH')->toContain('lang="fr"')
            ->not->toContain('All rights reserved')->not->toContain('Regards');
    }
});

it('journals sent e-mails, strips internal headers and suppresses duplicates', function () {
    $company = company();
    $invitation = CompanyInvitation::query()->create(['company_id' => $company->id, 'email' => 'moussa@example.test', 'role' => CompanyRole::Driver, 'token_hash' => str_repeat('b', 64), 'expires_at' => now()->addDays(7)]);

    Notification::route('mail', 'moussa@example.test')->notify(new CompanyInvitationNotification($invitation, 'https://transpro.test/i/1'));
    Notification::route('mail', 'moussa@example.test')->notify(new CompanyInvitationNotification($invitation, 'https://transpro.test/i/1'));

    $logs = EmailLog::query()->orderBy('id')->get();
    expect($logs)->toHaveCount(2)
        ->and($logs[0]->status)->toBe('sent')->and($logs[0]->template)->toBe('member.invitation')->and($logs[0]->company_id)->toBe($company->id)
        ->and($logs[0]->maskedRecipient())->toBe('m***@example.test')
        ->and($logs[1]->status)->toBe('suppressed')
        ->and(sentMessages())->toHaveCount(1);

    $headers = sentMessages()[0]->getOriginalMessage()->getHeaders();
    expect($headers->has('X-Transpro-Template'))->toBeFalse()->and($headers->has('X-Transpro-Dedupe'))->toBeFalse();
});

it('redirects every e-mail to the sandbox address when enabled', function () {
    config(['mail.sandbox.enabled' => true, 'mail.sandbox.to' => 'recette@transpro.test']);
    app(MailConfiguration::class)->apply();

    identityUser(['email' => 'client@example.test'])->notify(new WelcomeNotification);

    expect(sentMessages()[0]->getOriginalMessage()->getTo()[0]->getAddress())->toBe('recette@transpro.test');
});

it('notifies members of status changes and of sensitive permission changes only', function () {
    Notification::fake();
    $company = company();
    $owner = member($company, CompanyRole::Owner);
    $cashier = member($company, CompanyRole::Cashier);
    $m = membership($company, $cashier);

    app(ChangeMembershipStatus::class)->handle($owner, $m, MembershipStatus::Suspended, 'Congé');
    Notification::assertSentTo($cashier, MembershipStatusChanged::class);

    app(ChangeMembershipStatus::class)->handle($owner, $m->refresh(), MembershipStatus::Active);
    $role = fn (CompanyRole $r) => Role::query()->whereNull('company_id')->where('name', $r->value)->value('id');
    app(AssignMemberRoles::class)->handle($owner, $m->refresh(), [$role(CompanyRole::Cashier), $role(CompanyRole::BoardingAgent)]);
    Notification::assertNotSentTo($cashier, SensitivePermissionsChanged::class);

    app(AssignMemberRoles::class)->handle($owner, $m->refresh(), [$role(CompanyRole::CashOfficer)]);
    Notification::assertSentTo($cashier, SensitivePermissionsChanged::class);
});

it('stores SMTP settings encrypted, never shows the password and sends a real test through the active mailer', function () {
    $admin = identityUser(['account_type' => AccountType::PlatformAdmin, 'email' => 'admin@ecomtouch.test']);
    $admin->forceFill(['platform_role' => PlatformRole::SuperAdmin->value, 'two_factor_secret' => 'JBSWY3DPEHPK3PXP', 'two_factor_confirmed_at' => now()])->save();

    $this->actingAs($admin)->put('/super-admin/e-mails', [
        'host' => 'smtp.hostinger.com', 'port' => 465, 'scheme' => 'smtps', 'username' => 'no-reply@transpro.africa',
        'password' => 'Secret-SMTP-de-test', 'from_address' => 'no-reply@transpro.africa', 'from_name' => 'TRANSPRO',
    ])->assertSessionHas('success');

    expect(DB::table('platform_settings')->pluck('value')->implode(' '))->not->toContain('Secret-SMTP-de-test');
    $this->actingAs($admin)->get('/super-admin/e-mails')->assertInertia(fn ($page) => $page
        ->component('platform/Mail')
        ->where('config.host', 'smtp.hostinger.com')->where('config.passwordSet', true)->where('config.source', 'platform')->where('config.isHostinger', true)
        ->missing('config.password'));
    expect(json_encode(AuditLog::query()->withoutGlobalScopes()->get()))->not->toContain('Secret-SMTP-de-test');

    // En test, le pilote reste « array » : aucun envoi réel vers Hostinger.
    config(['mail.default' => 'array']);
    $this->actingAs($admin)->post('/super-admin/e-mails/test')->assertSessionHas('success');
    expect(EmailLog::query()->where('template', 'platform.smtp_test')->value('status'))->toBe('sent');

    $support = identityUser(['account_type' => AccountType::PlatformAdmin]);
    $support->forceFill(['platform_role' => PlatformRole::Support->value, 'two_factor_secret' => 'JBSWY3DPEHPK3PXP', 'two_factor_confirmed_at' => now()])->save();
    $this->actingAs($support)->get('/super-admin/e-mails')->assertForbidden();
});

it('keeps MailerLite disabled without a key and calls its API with a key', function () {
    expect(app(MarketingAudience::class))->toBeInstanceOf(NullMarketingAudience::class)
        ->and(app(MarketingAudience::class)->subscribe('a@b.test'))->toBeFalse();

    Http::fake(['connect.mailerlite.com/*' => Http::response(['data' => ['id' => '1']], 201)]);
    $audience = new MailerLiteAudience('cle-de-test', '42');
    expect($audience->subscribe('awa@example.test', ['name' => 'Awa']))->toBeTrue();

    Http::assertSent(fn ($request) => $request->url() === 'https://connect.mailerlite.com/api/subscribers'
        && $request->hasHeader('Authorization', 'Bearer cle-de-test')
        && $request['groups'] === ['42']);
});
