<?php

declare(strict_types=1);

use App\Modules\Audit\Models\AuditLog;
use App\Modules\Companies\Actions\Members\AssignMemberRoles;
use App\Modules\Companies\Actions\Members\ChangeMembershipStatus;
use App\Modules\Companies\Actions\Roles\DeleteCustomRole;
use App\Modules\Companies\Actions\Roles\SaveCustomRole;
use App\Modules\Companies\Models\Role;
use App\Modules\Companies\Support\AccessGuard;
use App\Modules\Identity\Actions\Invitations\InviteEmployee;
use App\Modules\Identity\Enums\CompanyRole;
use App\Modules\Identity\Enums\MembershipStatus;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

function systemRole(CompanyRole $role): Role
{
    return Role::query()->whereNull('company_id')->where('name', $role->value)->firstOrFail();
}

beforeEach(function () {
    $this->company = company();
    $this->owner = member($this->company, CompanyRole::Owner);
    $this->manager = member($this->company, CompanyRole::Manager);
    $this->hr = member($this->company, CompanyRole::HrManager);
    $this->cashier = member($this->company, CompanyRole::Cashier);
    $this->assign = app(AssignMemberRoles::class);
    $this->status = app(ChangeMembershipStatus::class);
    $this->guard = app(AccessGuard::class);
});

it('assigns roles inside the company and updates the main function', function () {
    $m = $this->assign->handle($this->owner, membership($this->company, $this->cashier), [systemRole(CompanyRole::Cashier)->id, systemRole(CompanyRole::AgencyManager)->id]);

    expect($m->role)->toBe(CompanyRole::AgencyManager)
        ->and($this->guard->permissionsOf($this->cashier, $this->company))->toContain('trips.create', 'tickets.create');
});

it('refuses any change on one\'s own membership (no self-escalation)', function () {
    expect(fn () => $this->assign->handle($this->manager, membership($this->company, $this->manager), [systemRole(CompanyRole::Owner)->id]))
        ->toThrow(AuthorizationException::class, 'propres droits');
});

it('refuses granting a role beyond one\'s own permissions', function () {
    // Le responsable RH peut modifier les collaborateurs mais ne possède pas les droits financiers.
    expect(fn () => $this->assign->handle($this->hr, membership($this->company, $this->cashier), [systemRole(CompanyRole::FinanceManager)->id]))
        ->toThrow(AuthorizationException::class, 'ne possédez pas');
});

it('reserves the owner role to owners', function () {
    expect(fn () => $this->assign->handle($this->manager, membership($this->company, $this->cashier), [systemRole(CompanyRole::Owner)->id]))
        ->toThrow(AuthorizationException::class, 'Seul un propriétaire');

    $this->assign->handle($this->owner, membership($this->company, $this->manager), [systemRole(CompanyRole::Owner)->id]);
    expect($this->guard->isOwner($this->manager, $this->company->id))->toBeTrue();
});

it('protects the last active owner', function () {
    $other = member($this->company, CompanyRole::Owner);
    $this->status->handle($other, membership($this->company, $this->owner), MembershipStatus::Suspended);

    // Il ne reste qu'un propriétaire actif : ni retrait de rôle, ni suspension, ni révocation.
    $last = membership($this->company, $other);
    expect(fn () => $this->status->handle($this->manager, $last, MembershipStatus::Suspended))->toThrow(AuthorizationException::class)
        ->and(fn () => $this->status->handle($this->manager, $last, MembershipStatus::Revoked))->toThrow(AuthorizationException::class);

    expect(fn () => $this->guard->assertNotLastOwner($last))->toThrow(AuthorizationException::class, 'au moins un propriétaire');

    // Avec deux propriétaires actifs, un propriétaire peut en rétrograder un autre.
    $this->status->handle($other, membership($this->company, $this->owner), MembershipStatus::Active);
    $this->assign->handle($this->owner, $last, [systemRole(CompanyRole::Manager)->id]);
    expect($this->guard->isOwner($other, $this->company->id))->toBeFalse();
});

it('lets a non-owner never act on an owner', function () {
    expect(fn () => $this->status->handle($this->manager, membership($this->company, $this->owner), MembershipStatus::Suspended))
        ->toThrow(AuthorizationException::class, 'Seul un propriétaire');
});

it('suspends, reactivates and revokes a membership with a full history', function () {
    $m = membership($this->company, $this->cashier);

    $this->status->handle($this->manager, $m, MembershipStatus::Suspended, 'Absence prolongée');
    expect($m->refresh()->status)->toBe('suspended')->and($this->guard->permissionsOf($this->cashier, $this->company))->toBeEmpty();

    $this->status->handle($this->manager, $m, MembershipStatus::Active);
    expect($this->guard->permissionsOf($this->cashier, $this->company))->toContain('tickets.create');

    $this->status->handle($this->owner, $m, MembershipStatus::Revoked);
    expect(DB::table('model_has_roles')->where('company_id', $this->company->id)->where('model_id', $this->cashier->id)->count())->toBe(0)
        ->and(fn () => $this->status->handle($this->owner, $m->refresh(), MembershipStatus::Active))->toThrow(InvalidArgumentException::class);

    $actions = app(TenantContext::class)->runAs($this->company, fn () => AuditLog::query()->where('subject_id', $m->id)->orderBy('id')->pluck('action')->all());
    expect($actions)->toBe(['member.suspended', 'member.reactivated', 'member.revoked']);
});

it('requires the right permission for each action', function () {
    expect(fn () => $this->status->handle($this->cashier, membership($this->company, $this->hr), MembershipStatus::Suspended))
        ->toThrow(AuthorizationException::class, 'pas la permission')
        ->and(fn () => $this->status->handle($this->hr, membership($this->company, $this->cashier), MembershipStatus::Revoked))
        ->toThrow(AuthorizationException::class, 'pas la permission'); // le RH ne peut pas révoquer (members.delete)
});

it('never uses the permissions of another company', function () {
    $other = company('Kanaga Voyages');
    member($other, CompanyRole::Owner, $this->cashier);

    expect($this->guard->permissionsOf($this->cashier, $other))->toContain('members.delete')
        ->and($this->guard->permissionsOf($this->cashier, $this->company))->not->toContain('members.delete')
        ->and(fn () => $this->status->handle($this->cashier, membership($this->company, $this->hr), MembershipStatus::Revoked))->toThrow(AuthorizationException::class);

    $foreign = app(SaveCustomRole::class)->handle($this->cashier, $other, 'Chef de quai', ['boarding.view']);
    expect(fn () => $this->assign->handle($this->owner, membership($this->company, $this->hr), [systemRole(CompanyRole::HrManager)->id, $foreign->id]))
        ->toThrow(InvalidArgumentException::class, 'introuvable');
});

it('manages custom roles within the actor\'s own permissions', function () {
    $save = app(SaveCustomRole::class);

    expect(fn () => $save->handle($this->hr, $this->company, 'Assistant RH', ['hr.view']))->toThrow(AuthorizationException::class, 'pas la permission');

    $role = $save->handle($this->manager, $this->company, 'Assistant RH', ['hr.view', 'members.view']);
    expect($role->company_id)->toBe($this->company->id)->and($role->permissions->pluck('name')->all())->toEqualCanonicalizing(['hr.view', 'members.view']);

    expect(fn () => $save->handle($this->manager, $this->company, 'Gérant abonnement', ['subscription.administer']))->toThrow(AuthorizationException::class, 'ne possédez pas')
        ->and(fn () => $save->handle($this->manager, $this->company, 'assistant rh', ['hr.view']))->toThrow(InvalidArgumentException::class, 'déjà ce nom')
        ->and(fn () => $save->handle($this->owner, $this->company, 'X', ['inexistant.view']))->toThrow(InvalidArgumentException::class)
        ->and(fn () => $save->handle($this->owner, $this->company, 'Guichetier modifié', ['tickets.view'], null, systemRole(CompanyRole::Cashier)))->toThrow(AuthorizationException::class, 'système');

    // Rôle additionnel : la fonction principale (rôle système) reste obligatoire.
    expect(fn () => $this->assign->handle($this->owner, membership($this->company, $this->cashier), [$role->id]))->toThrow(InvalidArgumentException::class, 'fonction');
    $this->assign->handle($this->owner, membership($this->company, $this->cashier), [systemRole(CompanyRole::Cashier)->id, $role->id]);

    expect(fn () => app(DeleteCustomRole::class)->handle($this->owner, $this->company->id, $role))->toThrow(InvalidArgumentException::class, 'encore attribué')
        ->and(fn () => app(DeleteCustomRole::class)->handle($this->owner, $this->company->id, systemRole(CompanyRole::Cashier)))->toThrow(AuthorizationException::class);
});

it('grants the matching Spatie role to every membership, including legacy creations', function () {
    expect($this->guard->rolesOf($this->cashier->id, $this->company->id)->pluck('name')->all())->toBe(['cashier'])
        ->and(CompanyRole::Cashier->canInvite())->toBeFalse()
        ->and(CompanyRole::Manager->canInvite())->toBeTrue();
});

it('limits invitations to the inviter\'s own permissions', function () {
    $invite = app(InviteEmployee::class);

    $result = $invite->handle($this->company, $this->manager, CompanyRole::Cashier, ['email' => 'nouveau.guichetier@example.test']);
    expect($result['invitation']->role)->toBe(CompanyRole::Cashier);

    // Le responsable RH invite, mais seulement vers des fonctions couvertes par ses propres droits.
    expect(fn () => $invite->handle($this->company, $this->hr, CompanyRole::Cashier, ['email' => 'guichet@example.test']))
        ->toThrow(AuthorizationException::class, 'ne possédez pas')
        ->and(fn () => $invite->handle($this->company, $this->manager, CompanyRole::Owner, ['email' => 'owner@example.test']))
        ->toThrow(InvalidArgumentException::class)
        ->and(fn () => $invite->handle($this->company, $this->cashier, CompanyRole::Cashier, ['email' => 'x@example.test']))
        ->toThrow(AuthorizationException::class);
});
