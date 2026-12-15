<?php

declare(strict_types=1);

namespace App\Modules\Companies\Actions\Roles;

use App\Modules\Audit\Support\AuditLogger;
use App\Modules\Companies\Models\Role;
use App\Modules\Companies\Support\AccessGuard;
use App\Modules\Identity\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use Spatie\Permission\PermissionRegistrar;

final class DeleteCustomRole
{
    public function __construct(private readonly AccessGuard $guard, private readonly AuditLogger $audit) {}

    /**
     * @throws AuthorizationException
     */
    public function handle(User $actor, int $companyId, Role $role): void
    {
        $this->guard->authorize($actor, $companyId, 'roles.delete');
        if ($role->company_id === null || $role->is_system) {
            throw new AuthorizationException('Les rôles système ne peuvent pas être supprimés.');
        }
        if ($role->company_id !== $companyId) {
            throw new AuthorizationException('Ce rôle appartient à une autre compagnie.');
        }
        if (DB::table('model_has_roles')->where('role_id', $role->id)->exists()) {
            throw new InvalidArgumentException('Ce rôle est encore attribué : retirez-le des collaborateurs concernés avant de le supprimer.');
        }

        $label = $role->label;
        $role->delete();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->audit->record('role.deleted', $actor, null, ['role_id' => $role->id, 'label' => $label], $companyId);
    }
}
