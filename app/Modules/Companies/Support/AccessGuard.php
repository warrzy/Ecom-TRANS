<?php

declare(strict_types=1);

namespace App\Modules\Companies\Support;

use App\Modules\Companies\Models\Company;
use App\Modules\Companies\Models\Role;
use App\Modules\Identity\Enums\CompanyRole;
use App\Modules\Identity\Enums\MembershipStatus;
use App\Modules\Identity\Models\CompanyMembership;
use App\Modules\Identity\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;

/**
 * Règles de sécurité des droits, évaluées directement en base pour une
 * compagnie donnée (indépendamment de la compagnie active de la requête) :
 *  - droits effectifs = union des permissions des rôles attribués DANS cette compagnie ;
 *  - aucune action sur sa propre appartenance (pas d'auto-attribution) ;
 *  - on ne délègue que ce que l'on possède (sauf propriétaire) ;
 *  - seul un propriétaire attribue ou retire le rôle propriétaire ;
 *  - le dernier propriétaire actif ne peut être ni retiré, ni suspendu, ni révoqué.
 */
final class AccessGuard
{
    /**
     * @return Collection<int, string>
     */
    public function permissionsOf(User $user, Company|int $company): Collection
    {
        $companyId = $company instanceof Company ? $company->id : $company;

        $usable = CompanyMembership::query()->usable()->where('user_id', $user->id)->where('company_id', $companyId)->exists();
        if (! $usable) {
            return collect();
        }

        return DB::table('model_has_roles as mr')
            ->join('roles as r', 'r.id', '=', 'mr.role_id')
            ->join('role_has_permissions as rp', 'rp.role_id', '=', 'r.id')
            ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
            ->where('mr.company_id', $companyId)
            ->where('mr.model_type', $user->getMorphClass())
            ->where('mr.model_id', $user->id)
            ->where(fn ($q) => $q->whereNull('r.company_id')->orWhere('r.company_id', $companyId))
            ->distinct()->orderBy('p.name')->pluck('p.name');
    }

    /**
     * @return Collection<int, Role>
     */
    public function rolesOf(int $userId, int $companyId): Collection
    {
        return Role::query()
            ->join('model_has_roles as mr', 'mr.role_id', '=', 'roles.id')
            ->where('mr.company_id', $companyId)->where('mr.model_id', $userId)->where('mr.model_type', (new User)->getMorphClass())
            ->where(fn ($q) => $q->whereNull('roles.company_id')->orWhere('roles.company_id', $companyId))
            ->select('roles.*')->orderBy('roles.id')->get();
    }

    public function isOwner(User $user, int $companyId): bool
    {
        return $this->rolesOf($user->id, $companyId)->contains(fn (Role $r): bool => $r->systemRole() === CompanyRole::Owner)
            && CompanyMembership::query()->usable()->where('user_id', $user->id)->where('company_id', $companyId)->exists();
    }

    /**
     * @throws AuthorizationException
     */
    public function authorize(User $actor, int $companyId, string $permission): void
    {
        if (! $this->permissionsOf($actor, $companyId)->contains($permission)) {
            throw new AuthorizationException("Vous n'avez pas la permission nécessaire pour cette action.");
        }
    }

    /**
     * @throws AuthorizationException
     */
    public function assertNotSelf(User $actor, CompanyMembership $target): void
    {
        if ($actor->id === $target->user_id) {
            throw new AuthorizationException('Vous ne pouvez pas modifier vos propres droits ou votre propre statut.');
        }
    }

    /**
     * Interdit d'attribuer un rôle dont les permissions dépassent celles de l'acteur.
     *
     * @param  iterable<Role>  $roles
     *
     * @throws AuthorizationException
     */
    public function assertCanGrant(User $actor, int $companyId, iterable $roles): void
    {
        $isOwner = $this->isOwner($actor, $companyId);
        $mine = $this->permissionsOf($actor, $companyId);

        foreach ($roles as $role) {
            if ($role->company_id !== null && $role->company_id !== $companyId) {
                throw new AuthorizationException('Ce rôle appartient à une autre compagnie.');
            }
            if ($role->systemRole() === CompanyRole::Owner && ! $isOwner) {
                throw new AuthorizationException('Seul un propriétaire peut attribuer le rôle propriétaire.');
            }
            if (! $isOwner) {
                $this->assertSubset($role->permissions->map(fn (Permission $p): string => $p->name)->values()->all(), $mine);
            }
        }
    }

    /**
     * @param  array<int, string>  $permissions
     * @param  Collection<int, string>  $mine
     *
     * @throws AuthorizationException
     */
    public function assertSubset(array $permissions, Collection $mine): void
    {
        $excess = array_diff($permissions, $mine->all());
        if ($excess !== []) {
            throw new AuthorizationException('Vous ne pouvez pas déléguer des permissions que vous ne possédez pas : '.implode(', ', array_slice($excess, 0, 5)).'.');
        }
    }

    /**
     * Protège le dernier propriétaire actif d'une compagnie.
     *
     * @throws AuthorizationException
     */
    public function assertNotLastOwner(CompanyMembership $target): void
    {
        $ownerRoleId = Role::query()->whereNull('company_id')->where('name', CompanyRole::Owner->value)->value('id');

        $owners = DB::table('model_has_roles as mr')
            ->join('company_memberships as m', fn ($j) => $j->on('m.user_id', '=', 'mr.model_id')->on('m.company_id', '=', 'mr.company_id'))
            ->where('mr.company_id', $target->company_id)->where('mr.role_id', $ownerRoleId)
            ->where('mr.model_type', (new User)->getMorphClass())
            ->where('m.status', MembershipStatus::Active->value)->where('m.kind', CompanyMembership::KIND_MEMBER)
            ->pluck('mr.model_id');

        if ($owners->contains($target->user_id) && $owners->count() <= 1) {
            throw new AuthorizationException('Action impossible : la compagnie doit conserver au moins un propriétaire actif.');
        }
    }

    /**
     * @throws AuthorizationException
     */
    public function assertCanManage(User $actor, CompanyMembership $target): void
    {
        $this->assertNotSelf($actor, $target);
        if ($this->isOwner($target->user, $target->company_id) && ! $this->isOwner($actor, $target->company_id)) {
            throw new AuthorizationException("Seul un propriétaire peut modifier l'appartenance d'un autre propriétaire.");
        }
    }
}
