<?php

declare(strict_types=1);

use App\Modules\Audit\Models\AuditLog;
use App\Modules\Companies\Enums\CompanyStatus;
use App\Modules\Companies\Support\ActiveCompany;
use App\Modules\Identity\Enums\CompanyRole;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    $this->a = company('Sahel Express');
    $this->b = company('Kanaga Voyages');
    $this->user = member($this->a, CompanyRole::Cashier);
    member($this->b, CompanyRole::Owner, $this->user);
    // Propriétaire d'une compagnie : double authentification obligatoire.
    $this->user->forceFill(['two_factor_secret' => 'JBSWY3DPEHPK3PXP', 'two_factor_confirmed_at' => now()])->save();

    // Route métier de test : exige une compagnie active et une permission.
    Route::middleware(['web', 'auth', 'company', 'can:members.create'])->get('/_test/metier', fn () => response()->json([
        'company' => app(TenantContext::class)->id(),
    ]));
    Route::middleware(['web', 'auth', 'company'])->get('/_test/compagnie', fn () => response()->json(['company' => app(TenantContext::class)->id()]));
});

it('lets one user belong to several companies with different roles', function () {
    $this->actingAs($this->user);

    $this->post("/compagnies/{$this->a->uuid}/activer")->assertRedirect('/espace');
    $this->getJson('/_test/metier')->assertForbidden(); // guichetier chez Sahel Express

    $this->post("/compagnies/{$this->b->uuid}/activer")->assertRedirect('/espace');
    $this->getJson('/_test/metier')->assertOk()->assertJson(['company' => $this->b->id]); // propriétaire chez Kanaga
});

it('remembers the last company and restores it at the next session', function () {
    $this->actingAs($this->user)->post("/compagnies/{$this->b->uuid}/activer");

    expect($this->user->refresh()->current_company_id)->toBe($this->b->id);

    $this->flushSession();
    $this->actingAs($this->user->refresh())->getJson('/_test/compagnie')->assertJson(['company' => $this->b->id]);
});

it('refuses switching to a company the user does not belong to', function () {
    $other = company('Rakieta');

    $this->actingAs($this->user)->from('/compagnies')->post("/compagnies/{$other->uuid}/activer")
        ->assertRedirect('/compagnies')->assertSessionHas('error', "Vous n'avez pas accès à cette compagnie.");
    expect($this->user->refresh()->current_company_id)->not->toBe($other->id);
});

it('refuses business requests without a valid company (secure by default)', function () {
    $alone = identityUser();

    $this->actingAs($alone)->getJson('/_test/compagnie')->assertForbidden()->assertJson(['code' => 'company_required']);
    $this->actingAs($alone)->get('/_test/compagnie')->assertRedirect('/compagnies');
});

it('drops a suspended membership or a suspended company immediately', function () {
    $this->actingAs($this->user)->post("/compagnies/{$this->b->uuid}/activer");
    membership($this->b, $this->user)->forceFill(['status' => 'suspended'])->save();

    // Repli automatique sur l'autre compagnie, jamais sur la compagnie suspendue.
    $this->getJson('/_test/compagnie')->assertJson(['company' => $this->a->id]);

    $this->a->forceFill(['status' => CompanyStatus::Suspended])->save();
    $this->getJson('/_test/compagnie')->assertForbidden();
});

it('never substitutes another company when the API asks for one explicitly', function () {
    $other = company('Rakieta');

    $this->actingAs($this->user)->getJson('/_test/compagnie', ['X-Company' => $other->uuid])->assertForbidden();
    $this->actingAs($this->user)->getJson('/_test/compagnie', ['X-Company' => $this->a->uuid])->assertJson(['company' => $this->a->id]);
});

it('refreshes Spatie permissions as soon as the company changes', function () {
    $active = app(ActiveCompany::class);

    $active->switch($this->user, $this->a, null);
    expect($this->user->can('members.create'))->toBeFalse()->and($this->user->can('tickets.create'))->toBeTrue();

    $active->switch($this->user, $this->b, null);
    expect($this->user->can('members.create'))->toBeTrue()->and($this->user->can('subscription.administer'))->toBeTrue();
});

it('journals every company switch in the target company', function () {
    $this->actingAs($this->user)->post("/compagnies/{$this->b->uuid}/activer");

    $log = app(TenantContext::class)->runAs($this->b, fn () => AuditLog::query()->where('action', 'company.switched')->first());
    expect($log)->not->toBeNull()->and($log->actor_id)->toBe($this->user->id);
});

it('shares the active company, the accessible companies and the effective permissions', function () {
    $this->actingAs($this->user)->post("/compagnies/{$this->a->uuid}/activer");

    $this->get('/compagnies')->assertInertia(fn ($page) => $page
        ->component('companies/Index')
        ->has('companies', 2)
        ->where('tenancy.active.name', 'Sahel Express')
        ->where('tenancy.active.role', 'Guichetier')
        ->has('tenancy.companies', 2)
        ->where('tenancy.permissions', fn ($permissions) => collect($permissions)->contains('tickets.create') && ! collect($permissions)->contains('members.create'))
        ->where('tenancy.platform', null));
});
