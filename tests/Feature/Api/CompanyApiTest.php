<?php

declare(strict_types=1);

use App\Modules\Companies\Models\Role;
use App\Modules\Identity\Enums\CompanyRole;
use App\Modules\Identity\Models\CompanyInvitation;
use Illuminate\Support\Facades\Notification;
use Laravel\Sanctum\Sanctum;

beforeEach(function () {
    Notification::fake();
    $this->a = company('Sahel Express');
    $this->b = company('Kanaga Voyages');
    $this->owner = member($this->a, CompanyRole::Owner);
    $this->owner->forceFill(['two_factor_secret' => 'JBSWY3DPEHPK3PXP', 'two_factor_confirmed_at' => now()])->save();
    member($this->b, CompanyRole::Cashier, $this->owner);
    $this->cashier = member($this->a, CompanyRole::Cashier);
    Sanctum::actingAs($this->owner);
});

it('lists the account companies and activates one', function () {
    $this->getJson('/api/v1/companies')->assertOk()->assertJsonCount(2, 'data')->assertJsonStructure(['data' => [['id', 'name', 'function', 'function_label', 'usable', 'remembered']]]);

    $this->postJson("/api/v1/companies/{$this->b->uuid}/activate")->assertOk()
        ->assertJsonPath('data.company.name', 'Kanaga Voyages')->assertJsonPath('data.function', 'cashier')
        ->assertJsonPath('data.permissions', fn (array $p) => in_array('tickets.create', $p, true) && ! in_array('members.view', $p, true));

    $this->postJson('/api/v1/companies/'.company('Rakieta')->uuid.'/activate')->assertForbidden()->assertJsonPath('code', 'forbidden');
});

it('selects the company per request with X-Company and refuses foreign ones', function () {
    $this->getJson('/api/v1/company', ['X-Company' => $this->a->uuid])->assertOk()->assertJsonPath('data.function', 'owner');
    $this->getJson('/api/v1/company', ['X-Company' => $this->b->uuid])->assertOk()->assertJsonPath('data.function', 'cashier');
    $this->getJson('/api/v1/company', ['X-Company' => company('Rakieta')->uuid])->assertForbidden()->assertJsonPath('code', 'company_required');

    Sanctum::actingAs(identityUser());
    $this->getJson('/api/v1/company')->assertForbidden()->assertJsonPath('code', 'company_required');
});

it('paginates, filters and sorts members of the active company only', function () {
    member($this->a, CompanyRole::Driver, identityUser(['first_name' => 'Zakaria', 'last_name' => 'Zongo']));
    member($this->b, CompanyRole::Driver, identityUser(['first_name' => 'Intrus']));
    $h = ['X-Company' => $this->a->uuid];

    $this->getJson('/api/v1/company/members?per_page=2', $h)->assertOk()
        ->assertJsonCount(2, 'data')->assertJsonPath('meta.total', 3)->assertJsonPath('meta.last_page', 2)->assertJsonStructure(['links' => ['prev', 'next']]);
    $this->getJson('/api/v1/company/members?q=zongo', $h)->assertJsonCount(1, 'data')->assertJsonPath('data.0.function', 'Chauffeur');
    $this->getJson('/api/v1/company/members?sort=-name', $h)->assertJsonPath('data.0.name', 'Zakaria Zongo');
    $this->getJson('/api/v1/company/members?sort=mot_de_passe', $h)->assertUnprocessable()->assertJsonValidationErrors('sort');
    $this->getJson('/api/v1/company/members?q=Intrus', $h)->assertJsonCount(0, 'data');

    $foreign = membership($this->b, $this->owner)->id;
    $this->getJson("/api/v1/company/members/{$foreign}", $h)->assertNotFound()->assertJsonPath('code', 'not_found');
});

it('enforces permissions and business guards with explicit error codes', function () {
    $this->getJson('/api/v1/company/members', ['X-Company' => $this->b->uuid])->assertForbidden()->assertJsonPath('code', 'forbidden');

    $own = membership($this->a, $this->owner)->id;
    $this->postJson("/api/v1/company/members/{$own}/status", ['status' => 'suspended'], ['X-Company' => $this->a->uuid])
        ->assertForbidden()->assertJsonPath('message', 'Vous ne pouvez pas modifier vos propres droits ou votre propre statut.');

    $m = membership($this->a, $this->cashier)->id;
    $this->postJson("/api/v1/company/members/{$m}/status", ['status' => 'suspended', 'reason' => 'Congé'], ['X-Company' => $this->a->uuid])
        ->assertOk()->assertJsonPath('data.status', 'suspended');
    $agency = Role::query()->whereNull('company_id')->where('name', 'agency_manager')->value('id');
    $this->putJson("/api/v1/company/members/{$m}/roles", ['roles' => [$agency]], ['X-Company' => $this->a->uuid])->assertOk()->assertJsonPath('data.function', "Responsable d'agence");
});

it('manages invitations without ever returning the invitation link', function () {
    $h = ['X-Company' => $this->a->uuid];
    $created = $this->postJson('/api/v1/company/invitations', ['email' => 'moussa@example.test', 'role' => 'driver'], $h)->assertCreated();
    expect($created->getContent())->not->toContain('token')->not->toContain('/invitations/');

    $id = $created->json('data.id');
    $this->getJson('/api/v1/company/invitations', $h)->assertJsonPath('data.0.state', 'pending');
    $this->postJson("/api/v1/company/invitations/{$id}/resend", [], $h)->assertOk()->assertJsonPath('data.channel', 'email');
    $this->deleteJson("/api/v1/company/invitations/{$id}", [], $h)->assertOk()->assertJsonPath('data.state', 'revoked');
    expect(CompanyInvitation::query()->find($id)?->state())->toBe('revoked');
});

it('exposes roles and the permission catalogue, and saves custom roles', function () {
    $h = ['X-Company' => $this->a->uuid];
    $this->getJson('/api/v1/permissions')->assertOk()->assertJsonCount(20, 'data.resources')->assertJsonPath('data.actions.view', 'Consulter');
    $this->getJson('/api/v1/company/roles', $h)->assertOk()->assertJsonCount(21, 'data');

    $id = $this->postJson('/api/v1/company/roles', ['label' => 'Chef de quai', 'permissions' => ['boarding.view']], $h)->assertCreated()->json('data.id');
    $this->putJson("/api/v1/company/roles/{$id}", ['label' => 'Chef de quai', 'permissions' => ['boarding.view', 'boarding.validate']], $h)
        ->assertOk()->assertJsonPath('data.permissions', ['boarding.validate', 'boarding.view']);
    $this->postJson('/api/v1/company/roles', ['label' => 'X', 'permissions' => ['inconnu.view']], $h)->assertUnprocessable()->assertJsonPath('code', 'unprocessable');
    $this->deleteJson("/api/v1/company/roles/{$id}", [], $h)->assertOk();
});

it('blocks privileged accounts without 2FA from the API with an explicit code', function () {
    $director = member($this->a, CompanyRole::Manager);
    Sanctum::actingAs($director);

    $this->getJson('/api/v1/companies')->assertForbidden()->assertJsonPath('code', 'two_factor_enrollment_required');
});
