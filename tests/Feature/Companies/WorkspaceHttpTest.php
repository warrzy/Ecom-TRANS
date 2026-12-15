<?php

declare(strict_types=1);

use App\Modules\Audit\Models\AuditLog;
use App\Modules\Companies\Models\Role;
use App\Modules\Identity\Actions\Invitations\InviteEmployee;
use App\Modules\Identity\Enums\AccountType;
use App\Modules\Identity\Enums\CompanyRole;
use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\CompanyInvitation;
use App\Modules\Identity\Models\CompanyMembership;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Support\Facades\Notification;

beforeEach(function () {
    Notification::fake();
    $this->company = company();
    $this->owner = member($this->company, CompanyRole::Owner);
    $this->owner->forceFill(['two_factor_secret' => 'JBSWY3DPEHPK3PXP', 'two_factor_confirmed_at' => now()])->save();
    $this->cashier = member($this->company, CompanyRole::Cashier);
});

it('opens the company space with real figures for its administrators', function () {
    $this->actingAs($this->owner)->get('/app')->assertOk()->assertInertia(fn ($page) => $page
        ->component('workspace/Dashboard')
        ->where('company.name', 'Sahel Express')
        ->where('stats.active', 2)
        ->where('stats.pending_invitations', 0));
});

it('shows each screen only with its permission', function () {
    $this->actingAs($this->cashier)->get('/app')->assertOk()->assertInertia(fn ($page) => $page->where('stats', null)->where('activity', null));
    foreach (['/app/collaborateurs', '/app/invitations', '/app/roles', '/app/journal', '/app/acces-support'] as $url) {
        $this->actingAs($this->cashier)->get($url)->assertForbidden();
    }
    $this->actingAs(identityUser())->get('/app')->assertRedirect('/compagnies');
});

it('lists, searches and filters collaborators of the active company only', function () {
    $other = company('Kanaga Voyages');
    member($other, CompanyRole::Cashier, identityUser(['first_name' => 'Intrus']));
    member($this->company, CompanyRole::Driver, identityUser(['first_name' => 'Moussa', 'last_name' => 'Traoré']));

    $this->actingAs($this->owner)->get('/app/collaborateurs')->assertInertia(fn ($page) => $page->has('members.data', 3));
    $this->actingAs($this->owner)->get('/app/collaborateurs?q=traor')->assertInertia(fn ($page) => $page->has('members.data', 1)->where('members.data.0.function', 'Chauffeur'));
    $this->actingAs($this->owner)->get('/app/collaborateurs?q=Intrus')->assertInertia(fn ($page) => $page->has('members.data', 0));
    $driverRole = Role::query()->whereNull('company_id')->where('name', 'driver')->value('id');
    $this->actingAs($this->owner)->get("/app/collaborateurs?role={$driverRole}")->assertInertia(fn ($page) => $page->has('members.data', 1));
    $this->actingAs($this->owner)->get('/app/collaborateurs?status=suspended')->assertInertia(fn ($page) => $page->has('members.data', 0));
});

it('never exposes a membership of another company (404)', function () {
    $other = company('Kanaga Voyages');
    $foreign = member($other, CompanyRole::Cashier);
    $id = membership($other, $foreign)->id;

    $this->actingAs($this->owner)->get("/app/collaborateurs/{$id}")->assertNotFound();
    $this->actingAs($this->owner)->post("/app/collaborateurs/{$id}/statut", ['status' => 'suspended'])->assertNotFound();
});

it('updates roles and status from the member page, with server-side guards', function () {
    $m = membership($this->company, $this->cashier);
    $agency = Role::query()->whereNull('company_id')->where('name', 'agency_manager')->value('id');

    $this->actingAs($this->owner)->get("/app/collaborateurs/{$m->id}")->assertInertia(fn ($page) => $page->component('workspace/members/Show')->where('isSelf', false));
    $this->actingAs($this->owner)->put("/app/collaborateurs/{$m->id}/roles", ['roles' => [$agency]])->assertSessionHas('success');
    expect($m->refresh()->role)->toBe(CompanyRole::AgencyManager);

    $this->actingAs($this->owner)->post("/app/collaborateurs/{$m->id}/statut", ['status' => 'revoked'])->assertSessionHasErrors('reason');
    $this->actingAs($this->owner)->post("/app/collaborateurs/{$m->id}/statut", ['status' => 'suspended', 'reason' => 'Congé'])->assertSessionHas('success');
    expect($m->refresh()->status)->toBe('suspended');

    $own = membership($this->company, $this->owner);
    $this->actingAs($this->owner)->post("/app/collaborateurs/{$own->id}/statut", ['status' => 'suspended'])->assertSessionHas('error');
});

it('invites, resends and cancels invitations', function () {
    $this->actingAs($this->owner)->post('/app/invitations', ['email' => 'Awa@Example.test', 'role' => 'cashier', 'first_name' => 'Awa'])->assertSessionHas('success');
    $invitation = CompanyInvitation::query()->sole();
    $firstHash = $invitation->token_hash;

    $this->actingAs($this->owner)->post("/app/invitations/{$invitation->id}/relancer")->assertSessionHas('success');
    expect($invitation->refresh()->token_hash)->not->toBe($firstHash);

    $this->actingAs($this->owner)->delete("/app/invitations/{$invitation->id}")->assertSessionHas('success');
    expect($invitation->refresh()->state())->toBe('revoked');

    $this->actingAs($this->owner)->post('/app/invitations', ['role' => 'owner', 'email' => 'x@example.test'])->assertSessionHasErrors('role');
    $this->actingAs($this->owner)->post('/app/invitations', ['role' => 'cashier', 'phone' => '70 11 22 33'])->assertSessionHas('success'); // pilote SMS de test
    expect(CompanyInvitation::query()->where('phone', '+22670112233')->exists())->toBeTrue();
});

it('lets an existing account join another company with an invitation addressed to it', function () {
    $other = company('Kanaga Voyages');
    $boss = member($other, CompanyRole::Owner);
    $result = app(InviteEmployee::class)->handle($other, $boss, CompanyRole::Controller, ['email' => $this->cashier->email]);

    $this->actingAs($this->cashier)->get("/invitations/{$result['token']}")->assertInertia(fn ($page) => $page->where('viewer.matches', true));
    $this->actingAs($this->cashier)->post("/invitations/{$result['token']}/rejoindre")->assertRedirect('/espace');

    expect(CompanyMembership::query()->where('user_id', $this->cashier->id)->count())->toBe(2)
        ->and($this->cashier->refresh()->current_company_id)->toBe($other->id);

    // Un autre compte ne peut pas utiliser l'invitation.
    $again = app(InviteEmployee::class)->handle($other, $boss, CompanyRole::Controller, ['email' => 'quelquun@example.test']);
    $this->actingAs($this->owner)->get("/invitations/{$again['token']}")->assertInertia(fn ($page) => $page->where('viewer.matches', false));
    $this->actingAs($this->owner)->post("/invitations/{$again['token']}/rejoindre")->assertSessionHasErrors('token');
});

it('creates, edits and deletes custom roles from the matrix screen', function () {
    $this->actingAs($this->owner)->get('/app/roles')->assertInertia(fn ($page) => $page->component('workspace/roles/Index')->has('roles', 21)->has('catalog', 20)
        ->where('roles', fn ($roles) => collect($roles)->firstWhere('name', 'cashier')['members'] === 1));

    $this->actingAs($this->owner)->post('/app/roles', ['label' => 'Chef de quai', 'permissions' => ['boarding.view', 'boarding.validate']])->assertSessionHas('success');
    $role = Role::query()->where('company_id', $this->company->id)->sole();

    $this->actingAs($this->owner)->put("/app/roles/{$role->id}", ['label' => 'Chef de quai', 'permissions' => ['boarding.view']])->assertSessionHas('success');
    expect($role->refresh()->permissions->pluck('name')->all())->toBe(['boarding.view']);

    $system = Role::query()->whereNull('company_id')->where('name', 'cashier')->value('id');
    $this->actingAs($this->owner)->put("/app/roles/{$system}", ['label' => 'X', 'permissions' => ['tickets.view']])->assertSessionHas('error');

    $this->actingAs($this->owner)->delete("/app/roles/{$role->id}")->assertSessionHas('success');
    expect(Role::query()->where('company_id', $this->company->id)->count())->toBe(0);
});

it('shows the company audit log and grants support access from the screen', function () {
    $agent = identityUser(['account_type' => AccountType::PlatformAdmin]);
    $agent->forceFill(['platform_role' => PlatformRole::Support->value])->save();

    $this->actingAs($this->owner)->post('/app/acces-support', ['email' => 'inconnu@example.test', 'hours' => 4, 'reason' => 'Analyse des ventes'])->assertSessionHasErrors('email');
    $this->actingAs($this->owner)->post('/app/acces-support', ['email' => $agent->email, 'hours' => 4, 'reason' => 'Analyse des ventes'])->assertSessionHas('success');

    $this->actingAs($this->owner)->get('/app/journal')->assertInertia(fn ($page) => $page->where('entries.0.label', 'Accès support accordé'));
    $this->actingAs($this->owner)->get('/app/journal?action=member')->assertInertia(fn ($page) => $page->has('entries', 0));
    expect(app(TenantContext::class)->runAs($this->company, fn () => AuditLog::query()->count()))->toBeGreaterThan(0);
});

it('reserves /super-admin to platform accounts and filters its screens by platform permission', function () {
    $support = identityUser(['account_type' => AccountType::PlatformAdmin]);
    $support->forceFill(['platform_role' => PlatformRole::Support->value, 'two_factor_secret' => 'JBSWY3DPEHPK3PXP', 'two_factor_confirmed_at' => now()])->save();

    $this->actingAs($this->owner)->get('/super-admin')->assertForbidden();
    $this->actingAs($support)->get('/super-admin')->assertOk()->assertInertia(fn ($page) => $page->component('platform/Dashboard')->has('stats'));
    $this->actingAs($support)->get('/super-admin/compagnies')->assertOk();
    $this->actingAs($support)->get('/super-admin/demandes')->assertForbidden();
    $this->actingAs($support)->get('/super-admin/journal')->assertOk();
});

it('requires two-factor authentication for privileged company functions', function () {
    $director = member($this->company, CompanyRole::Manager);

    expect($director->requiresTwoFactor())->toBeTrue()->and($this->cashier->requiresTwoFactor())->toBeFalse();
    $this->actingAs($director)->get('/app/collaborateurs')->assertRedirect('/compte/securite');
});
