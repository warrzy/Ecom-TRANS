<?php

declare(strict_types=1);

use App\Modules\Companies\Http\Controllers;
use App\Modules\Companies\Http\Controllers\Workspace;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'two-factor.enrolled'])->group(function (): void {
    Route::get('/compagnies', Controllers\CompanyIndex::class)->name('companies.index');
    Route::post('/compagnies/{company:uuid}/activer', Controllers\SwitchCompany::class)->middleware('throttle:30,1')->name('companies.switch');

    /*
    | Espace compagnie (/app) : compagnie active obligatoire, chaque écran
    | protégé par sa permission. Les actions revérifient tout côté serveur.
    */
    Route::middleware('company')->prefix('app')->name('workspace.')->group(function (): void {
        Route::get('/', Workspace\Dashboard::class)->middleware('can:company.view')->name('dashboard');

        Route::get('/collaborateurs', Workspace\MembersIndex::class)->middleware('can:members.view')->name('members.index');
        Route::get('/collaborateurs/{membership}', Workspace\MemberShow::class)->whereNumber('membership')->middleware('can:members.view')->name('members.show');
        Route::put('/collaborateurs/{membership}/roles', Workspace\UpdateMemberRoles::class)->whereNumber('membership')->middleware('can:members.update')->name('members.roles');
        Route::post('/collaborateurs/{membership}/statut', Workspace\UpdateMemberStatus::class)->whereNumber('membership')->middleware('can:members.update')->name('members.status');

        Route::get('/invitations', Workspace\InvitationsIndex::class)->middleware('can:members.view')->name('invitations.index');
        Route::post('/invitations', Workspace\StoreInvitation::class)->middleware(['can:members.create', 'throttle:20,1'])->name('invitations.store');
        Route::post('/invitations/{invitation}/relancer', Workspace\ResendInvitation::class)->whereNumber('invitation')->middleware(['can:members.create', 'throttle:20,1'])->name('invitations.resend');
        Route::delete('/invitations/{invitation}', Workspace\RevokeInvitation::class)->whereNumber('invitation')->middleware('can:members.create')->name('invitations.destroy');

        Route::get('/roles', Workspace\RolesIndex::class)->middleware('can:roles.view')->name('roles.index');
        Route::post('/roles', Workspace\SaveRole::class)->middleware('can:roles.create')->name('roles.store');
        Route::put('/roles/{role}', Workspace\SaveRole::class)->whereNumber('role')->middleware('can:roles.update')->name('roles.update');
        Route::delete('/roles/{role}', Workspace\DeleteRole::class)->whereNumber('role')->middleware('can:roles.delete')->name('roles.destroy');

        Route::get('/journal', Workspace\AuditIndex::class)->middleware('can:audit.view')->name('audit.index');

        Route::get('/acces-support', Workspace\SupportAccessIndex::class)->middleware('can:support_access.view')->name('support.index');
        Route::post('/acces-support', Workspace\GrantSupport::class)->middleware('can:support_access.create')->name('support.store');
        Route::delete('/acces-support/{membership}', Workspace\RevokeSupport::class)->whereNumber('membership')->middleware('can:support_access.delete')->name('support.destroy');
    });
});

/*
| Administration centrale (/super-admin) : socle LOOP 02, modules complets en LOOP 03.
| Comptes de plateforme uniquement ; aucune donnée métier des compagnies.
*/
Route::middleware(['auth', 'two-factor.enrolled', 'platform'])->prefix('super-admin')->name('platform.')->group(function (): void {
    Route::get('/', Controllers\Platform\PlatformDashboard::class)->name('dashboard');
    Route::get('/compagnies', Controllers\Platform\PlatformCompanies::class)->middleware('can:platform.companies.view')->name('companies');
    Route::get('/demandes', Controllers\Platform\PlatformApplications::class)->middleware('can:platform.applications.view')->name('applications');
    Route::get('/journal', Controllers\Platform\PlatformAudit::class)->middleware('can:platform.audit.view')->name('audit');
});
