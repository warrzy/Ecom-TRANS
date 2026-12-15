<?php

declare(strict_types=1);

use App\Modules\Companies\Http\Controllers\Api;
use Illuminate\Support\Facades\Route;

/*
| API v1 — compagnies, collaborateurs, invitations, rôles et permissions.
| Compagnie active : en-tête X-Company (identifiant public), sinon la dernière
| compagnie mémorisée. Sans compagnie valide : 403 company_required.
*/
Route::middleware(['auth:sanctum', 'account.active', 'two-factor.enrolled', 'throttle:api'])->group(function (): void {
    Route::get('/permissions', Api\PermissionCatalogController::class)->name('permissions');
    Route::get('/companies', Api\ListCompanies::class)->name('companies.index');
    Route::post('/companies/{company:uuid}/activate', Api\ActivateCompany::class)->name('companies.activate');

    Route::middleware('company')->prefix('company')->name('company.')->group(function (): void {
        Route::get('/', Api\CompanyContext::class)->name('show');

        Route::get('/members', Api\ListMembers::class)->middleware('can:members.view')->name('members.index');
        Route::get('/members/{member}', Api\ShowMember::class)->whereNumber('member')->middleware('can:members.view')->name('members.show');
        Route::put('/members/{member}/roles', Api\UpdateMemberRoles::class)->whereNumber('member')->middleware('can:members.update')->name('members.roles');
        Route::post('/members/{member}/status', Api\UpdateMemberStatus::class)->whereNumber('member')->middleware('can:members.update')->name('members.status');

        Route::get('/invitations', Api\ListInvitations::class)->middleware('can:members.view')->name('invitations.index');
        Route::post('/invitations', Api\CreateInvitation::class)->middleware(['can:members.create', 'throttle:20,1'])->name('invitations.store');
        Route::post('/invitations/{invitation}/resend', Api\ResendInvitation::class)->whereNumber('invitation')->middleware(['can:members.create', 'throttle:20,1'])->name('invitations.resend');
        Route::delete('/invitations/{invitation}', Api\CancelInvitation::class)->whereNumber('invitation')->middleware('can:members.create')->name('invitations.destroy');

        Route::get('/roles', Api\ListRoles::class)->middleware('can:roles.view')->name('roles.index');
        Route::post('/roles', Api\SaveRole::class)->middleware('can:roles.create')->name('roles.store');
        Route::put('/roles/{role}', Api\SaveRole::class)->whereNumber('role')->middleware('can:roles.update')->name('roles.update');
        Route::delete('/roles/{role}', Api\DeleteRole::class)->whereNumber('role')->middleware('can:roles.delete')->name('roles.destroy');
    });
});
