<?php

declare(strict_types=1);

use App\Modules\Audit\Models\AuditLog;
use App\Modules\Companies\Actions\Support\GrantSupportAccess;
use App\Modules\Companies\Actions\Support\RevokeSupportAccess;
use App\Modules\Companies\Support\AccessGuard;
use App\Modules\Companies\Support\ActiveCompany;
use App\Modules\Identity\Enums\AccountType;
use App\Modules\Identity\Enums\CompanyRole;
use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\User;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

function platformUser(PlatformRole $role): User
{
    $user = identityUser(['account_type' => AccountType::PlatformAdmin]);
    // La double authentification est obligatoire pour les comptes de plateforme.
    $user->forceFill(['platform_role' => $role->value, 'two_factor_secret' => 'JBSWY3DPEHPK3PXP', 'two_factor_confirmed_at' => now()])->save();

    return $user->refresh();
}

beforeEach(function () {
    $this->company = company();
    $this->owner = member($this->company, CompanyRole::Owner);
    Route::middleware(['web', 'auth', 'company'])->get('/_test/donnees', fn () => response()->json(['company' => app(TenantContext::class)->id()]));
});

it('gives platform administrators no automatic access to company data', function () {
    $admin = platformUser(PlatformRole::SuperAdmin);

    $this->actingAs($admin)->getJson('/_test/donnees')->assertForbidden();
    expect(app(AccessGuard::class)->permissionsOf($admin, $this->company))->toBeEmpty()
        ->and(Gate::forUser($admin)->allows('platform.companies.view'))->toBeTrue()
        ->and(Gate::forUser($admin)->allows('members.view'))->toBeFalse();
    $this->actingAs($admin)->from('/compagnies')->post("/compagnies/{$this->company->uuid}/activer")->assertSessionHas('error');
});

it('evaluates platform permissions from the platform role only', function () {
    $support = platformUser(PlatformRole::Support);
    $owner = $this->owner;

    expect(Gate::forUser($support)->allows('platform.support.access'))->toBeTrue()
        ->and(Gate::forUser($support)->allows('platform.mail.administer'))->toBeFalse()
        ->and(Gate::forUser($owner)->allows('platform.companies.view'))->toBeFalse();
});

it('grants a temporary, read-only and journaled support access', function () {
    $agent = platformUser(PlatformRole::Support);
    $grant = app(GrantSupportAccess::class)->handle($this->owner, $this->company, $agent, 4, 'Erreur sur la clôture de caisse du 14/12');

    expect($grant->isSupport())->toBeTrue()->and($grant->role)->toBe(CompanyRole::Observer);

    $this->actingAs($agent)->post("/compagnies/{$this->company->uuid}/activer")->assertRedirect('/espace');
    $this->getJson('/_test/donnees')->assertJson(['company' => $this->company->id]);
    $permissions = app(AccessGuard::class)->permissionsOf($agent, $this->company);
    expect($permissions)->toContain('tickets.view')
        ->and($permissions->filter(fn ($p) => ! str_ends_with($p, '.view')))->toBeEmpty();

    // Journalisé côté compagnie ET côté plateforme.
    expect(app(TenantContext::class)->runAs($this->company, fn () => AuditLog::query()->where('action', 'support_access.granted')->count()))->toBe(1)
        ->and(app(TenantContext::class)->runAsLandlord(fn () => AuditLog::query()->whereNull('company_id')->where('action', 'support_access.granted')->count()))->toBe(1);

    // Expiration : l'accès est refusé dès l'échéance, puis clôturé par la tâche planifiée.
    $this->travel(5)->hours();
    expect(app(ActiveCompany::class)->usableMembership($agent, $this->company->id))->toBeNull();
    $this->artisan('access:expire-support')->expectsOutputToContain('1 accès support')->assertSuccessful();
    expect($grant->refresh()->status)->toBe('revoked')->and(app(AccessGuard::class)->rolesOf($agent->id, $this->company->id))->toBeEmpty();
});

it('refuses support access to non-support accounts, beyond 72 hours or without a reason', function () {
    $grant = app(GrantSupportAccess::class);
    $sales = platformUser(PlatformRole::Sales);
    $agent = platformUser(PlatformRole::Support);
    $cashier = member($this->company, CompanyRole::Cashier);

    expect(fn () => $grant->handle($this->owner, $this->company, $sales, 4, 'Motif suffisamment long'))->toThrow(InvalidArgumentException::class, 'support')
        ->and(fn () => $grant->handle($this->owner, $this->company, $agent, 73, 'Motif suffisamment long'))->toThrow(InvalidArgumentException::class, '72')
        ->and(fn () => $grant->handle($this->owner, $this->company, $agent, 4, 'court'))->toThrow(InvalidArgumentException::class, 'motif')
        ->and(fn () => $grant->handle($cashier, $this->company, $agent, 4, 'Motif suffisamment long'))->toThrow(AuthorizationException::class);
});

it('lets the company end a support access at any time', function () {
    $agent = platformUser(PlatformRole::Support);
    $membership = app(GrantSupportAccess::class)->handle($this->owner, $this->company, $agent, 8, 'Analyse du rapport de ventes');

    app(RevokeSupportAccess::class)->handle($this->owner, $membership);

    $this->actingAs($agent)->getJson('/_test/donnees')->assertForbidden();
});
