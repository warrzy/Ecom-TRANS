<?php

declare(strict_types=1);

use App\Modules\Companies\Access\PermissionCatalog;
use App\Modules\Companies\Access\PermissionsMatrixDocument;
use App\Modules\Companies\Access\RoleMatrix;
use App\Modules\Companies\Models\Role;
use App\Modules\Companies\Support\SyncAccessCatalog;
use App\Modules\Identity\Enums\CompanyRole;
use App\Modules\Identity\Enums\PlatformRole;
use Illuminate\Support\Facades\DB;

it('seeds the 21 system roles with their matrix and stays idempotent', function () {
    app(SyncAccessCatalog::class)->handle();
    app(SyncAccessCatalog::class)->handle();

    expect(Role::query()->whereNull('company_id')->where('is_system', true)->count())->toBe(21)
        ->and(DB::table('permissions')->count())->toBe(count(PermissionCatalog::all()));

    foreach (CompanyRole::cases() as $role) {
        $stored = Role::query()->whereNull('company_id')->where('name', $role->value)->firstOrFail()->permissions->pluck('name')->sort()->values()->all();
        $expected = collect(RoleMatrix::permissionsFor($role))->sort()->values()->all();
        expect($stored)->toBe($expected, "matrice du rôle {$role->value}");
    }
});

it('gives the owner every permission and keeps read-only roles read-only', function () {
    expect(RoleMatrix::permissionsFor(CompanyRole::Owner))->toEqualCanonicalizing(PermissionCatalog::all());

    $writes = fn (CompanyRole $role) => array_filter(RoleMatrix::permissionsFor($role), fn (string $p) => ! str_ends_with($p, '.view') && ! str_ends_with($p, '.export'));
    expect($writes(CompanyRole::Observer))->toBe([])
        ->and($writes(CompanyRole::Auditor))->toBe([])
        ->and(RoleMatrix::permissionsFor(CompanyRole::Observer))->not->toContain('audit.view', 'members.view');
});

it('never lets a role other than the owner administer the company or its subscription', function () {
    foreach (CompanyRole::cases() as $role) {
        if ($role === CompanyRole::Owner) {
            continue;
        }
        expect(RoleMatrix::permissionsFor($role))->not->toContain('company.administer', 'subscription.administer');
    }
});

it('covers every resource action of the catalogue in French', function () {
    foreach (PermissionCatalog::all() as $permission) {
        expect($permission)->toMatch('/^[a-z_]+\.[a-z]+$/')
            ->and(PermissionCatalog::label($permission))->not->toContain($permission);
    }
    expect(PermissionCatalog::expand(['tickets.*', '!tickets.refund']))->toContain('tickets.view')->not->toContain('tickets.refund');
});

it('keeps platform permissions separate from company permissions', function () {
    foreach (PlatformRole::cases() as $role) {
        foreach ($role->permissions() as $permission) {
            expect($permission)->toStartWith('platform.')->and(PermissionCatalog::exists($permission))->toBeFalse();
        }
    }
    expect(PlatformRole::Support->permissions())->toContain('platform.support.access')
        ->and(PlatformRole::Auditor->permissions())->each->toEndWith('.view');
});

it('syncs the catalogue from the command line', function () {
    $this->artisan('access:sync')->expectsOutputToContain('rôles système synchronisés')->assertSuccessful();
});

it('keeps docs/PERMISSIONS_MATRIX.md in sync with the catalogue', function () {
    expect(file_get_contents(base_path('docs/PERMISSIONS_MATRIX.md')))->toBe(PermissionsMatrixDocument::render());
});
