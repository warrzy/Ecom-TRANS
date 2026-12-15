<?php

declare(strict_types=1);

namespace App\Modules\Companies\Actions\Members;

use App\Modules\Audit\Support\AuditLogger;
use App\Modules\Companies\Models\Role;
use App\Modules\Companies\Notifications\SensitivePermissionsChanged;
use App\Modules\Companies\Support\AccessGuard;
use App\Modules\Identity\Enums\CompanyRole;
use App\Modules\Identity\Models\CompanyMembership;
use App\Modules\Identity\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Spatie\Permission\PermissionRegistrar;

/**
 * Attribue l'ensemble des rôles d'un collaborateur dans SA compagnie.
 * Au moins un rôle système (la fonction principale) est obligatoire ; les
 * rôles personnalisés s'ajoutent. Toutes les règles d'AccessGuard s'appliquent.
 */
final class AssignMemberRoles
{
    public function __construct(private readonly AccessGuard $guard, private readonly AuditLogger $audit) {}

    /**
     * @param  list<int>  $roleIds
     *
     * @throws AuthorizationException
     */
    public function handle(User $actor, CompanyMembership $membership, array $roleIds): CompanyMembership
    {
        $companyId = $membership->company_id;
        $this->guard->authorize($actor, $companyId, 'members.update');
        $this->guard->assertCanManage($actor, $membership);

        $roles = Role::query()->with('permissions')->whereIn('id', array_unique($roleIds))
            ->where(fn ($q) => $q->whereNull('company_id')->orWhere('company_id', $companyId))
            ->get();
        if ($roles->count() !== count(array_unique($roleIds))) {
            throw new InvalidArgumentException('Un des rôles demandés est introuvable dans cette compagnie.');
        }

        $primary = CompanyRole::highest($roles->map(fn (Role $r) => $r->systemRole())->filter());
        if ($primary === null) {
            throw new InvalidArgumentException('Choisissez au moins une fonction (rôle système) pour ce collaborateur.');
        }

        $before = $this->guard->rolesOf($membership->user_id, $companyId);
        $permissionsBefore = $this->guard->permissionsOf($membership->user, $companyId)->values()->all();
        $added = $roles->pluck('id')->diff($before->pluck('id'));
        $removed = $before->pluck('id')->diff($roles->pluck('id'));

        // Ne vérifier la délégation que sur ce qui change : retirer un rôle n'est pas déléguer.
        $this->guard->assertCanGrant($actor, $companyId, $roles->whereIn('id', $added->all()));
        $removedRoles = $before->whereIn('id', $removed->all());
        if ($removedRoles->contains(fn (Role $r) => $r->systemRole() === CompanyRole::Owner)) {
            if (! $this->guard->isOwner($actor, $companyId)) {
                throw new AuthorizationException('Seul un propriétaire peut retirer le rôle propriétaire.');
            }
            $this->guard->assertNotLastOwner($membership);
        }

        DB::transaction(function () use ($membership, $roles, $companyId, $primary): void {
            $morph = (new User)->getMorphClass();
            DB::table('model_has_roles')->where('company_id', $companyId)->where('model_type', $morph)->where('model_id', $membership->user_id)->delete();
            DB::table('model_has_roles')->insert($roles->map(fn (Role $r): array => [
                'role_id' => $r->id, 'model_type' => $morph, 'model_id' => $membership->user_id, 'company_id' => $companyId,
            ])->all());
            $membership->forceFill(['role' => $primary])->save();
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $membership->user->unsetRelation('roles')->unsetRelation('permissions');

        $permissionsAfter = $this->guard->permissionsOf($membership->user, $companyId)->values()->all();
        if ($membership->user->email !== null && SensitivePermissionsChanged::isSensitiveChange($permissionsBefore, $permissionsAfter)) {
            $membership->user->notify(new SensitivePermissionsChanged($membership->refresh(), $actor->full_name));
        }

        $this->audit->record('member.roles_changed', $actor, $membership, [
            'member_id' => $membership->user_id,
            'added' => $roles->whereIn('id', $added->all())->pluck('name')->values()->all(),
            'removed' => $removedRoles->pluck('name')->values()->all(),
        ], $companyId);

        return $membership->refresh();
    }
}
