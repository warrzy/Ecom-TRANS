<?php

declare(strict_types=1);

namespace App\Modules\Companies\Support;

use App\Modules\Companies\Access\PermissionCatalog;
use App\Modules\Companies\Access\RoleMatrix;
use App\Modules\Identity\Enums\CompanyRole;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

/**
 * Aligne la base sur le catalogue : permissions, rôles système et leur
 * matrice. Idempotent ; retire des rôles personnalisés les permissions qui
 * n'existent plus. N'écrit jamais d'attribution utilisateur.
 */
final class SyncAccessCatalog
{
    public const GUARD = 'web';

    /**
     * @return array{permissions: int, roles: int}
     */
    public function handle(): array
    {
        $now = now();
        $catalog = PermissionCatalog::all();

        DB::transaction(function () use ($catalog, $now): void {
            foreach ($catalog as $name) {
                DB::table('permissions')->insertOrIgnore(['name' => $name, 'guard_name' => self::GUARD, 'created_at' => $now, 'updated_at' => $now]);
            }
            DB::table('permissions')->where('guard_name', self::GUARD)->whereNotIn('name', $catalog)->delete();
            $permissionIds = DB::table('permissions')->where('guard_name', self::GUARD)->pluck('id', 'name');

            foreach (CompanyRole::cases() as $role) {
                $roleId = DB::table('roles')->whereNull('company_id')->where('name', $role->value)->where('guard_name', self::GUARD)->value('id');
                if ($roleId === null) {
                    $roleId = DB::table('roles')->insertGetId([
                        'company_id' => null, 'name' => $role->value, 'guard_name' => self::GUARD,
                        'label' => $role->label(), 'is_system' => true, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                } else {
                    DB::table('roles')->where('id', $roleId)->update(['label' => $role->label(), 'is_system' => true, 'updated_at' => $now]);
                }

                DB::table('role_has_permissions')->where('role_id', $roleId)->delete();
                DB::table('role_has_permissions')->insert(array_map(
                    fn (string $permission): array => ['role_id' => $roleId, 'permission_id' => $permissionIds[$permission]],
                    RoleMatrix::permissionsFor($role),
                ));
            }
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return ['permissions' => count($catalog), 'roles' => count(CompanyRole::cases())];
    }
}
