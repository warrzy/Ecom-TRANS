<?php

declare(strict_types=1);

namespace App\Modules\Companies\Actions\Roles;

use App\Modules\Audit\Support\AuditLogger;
use App\Modules\Companies\Access\PermissionCatalog;
use App\Modules\Companies\Models\Company;
use App\Modules\Companies\Models\Role;
use App\Modules\Companies\Support\AccessGuard;
use App\Modules\Companies\Support\SyncAccessCatalog;
use App\Modules\Identity\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Spatie\Permission\PermissionRegistrar;

/**
 * Création ou modification d'un rôle personnalisé d'une compagnie. Les rôles
 * système ne sont jamais modifiables ; on ne délègue que ses propres permissions.
 */
final class SaveCustomRole
{
    public function __construct(private readonly AccessGuard $guard, private readonly AuditLogger $audit) {}

    /**
     * @param  list<string>  $permissions
     *
     * @throws AuthorizationException
     */
    public function handle(User $actor, Company $company, string $label, array $permissions, ?string $description = null, ?Role $role = null): Role
    {
        $this->guard->authorize($actor, $company->id, $role === null ? 'roles.create' : 'roles.update');

        if ($role !== null && ($role->company_id === null || $role->is_system)) {
            throw new AuthorizationException('Les rôles système ne sont pas modifiables. Créez un rôle personnalisé.');
        }
        if ($role !== null && $role->company_id !== $company->id) {
            throw new AuthorizationException('Ce rôle appartient à une autre compagnie.');
        }

        $label = trim($label);
        if ($label === '' || mb_strlen($label) > 60) {
            throw new InvalidArgumentException('Le nom du rôle doit comporter entre 1 et 60 caractères.');
        }
        $permissions = array_values(array_unique($permissions));
        foreach ($permissions as $permission) {
            if (! PermissionCatalog::exists($permission)) {
                throw new InvalidArgumentException("Permission inconnue : {$permission}.");
            }
        }
        if ($permissions === []) {
            throw new InvalidArgumentException('Un rôle doit comporter au moins une permission.');
        }
        $duplicate = Role::query()->where('company_id', $company->id)->whereRaw('LOWER(label) = ?', [Str::lower($label)])
            ->when($role, fn ($q, Role $existing) => $q->whereKeyNot($existing->id))->exists();
        if ($duplicate) {
            throw new InvalidArgumentException('Un rôle porte déjà ce nom dans votre compagnie.');
        }

        if (! $this->guard->isOwner($actor, $company->id)) {
            $this->guard->assertSubset($permissions, $this->guard->permissionsOf($actor, $company->id));
        }

        $before = $role?->permissions->pluck('name')->all() ?? [];

        $role = DB::transaction(function () use ($company, $label, $description, $permissions, $role): Role {
            $role ??= new Role(['company_id' => $company->id, 'guard_name' => SyncAccessCatalog::GUARD, 'name' => 'c'.$company->id.'_'.Str::lower(Str::random(10))]);
            $role->forceFill(['label' => $label, 'description' => $description, 'is_system' => false])->save();

            $ids = DB::table('permissions')->where('guard_name', SyncAccessCatalog::GUARD)->whereIn('name', $permissions)->pluck('id');
            DB::table('role_has_permissions')->where('role_id', $role->id)->delete();
            DB::table('role_has_permissions')->insert($ids->map(fn ($id): array => ['role_id' => $role->id, 'permission_id' => $id])->all());

            return $role;
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $this->audit->record($before === [] ? 'role.created' : 'role.updated', $actor, $role, [
            'label' => $label,
            'added' => array_values(array_diff($permissions, $before)),
            'removed' => array_values(array_diff($before, $permissions)),
        ], $company->id);

        return $role->refresh()->load('permissions');
    }
}
