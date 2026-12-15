<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Workspace;

use App\Modules\Companies\Access\PermissionCatalog;
use App\Modules\Companies\Models\Role;
use App\Modules\Companies\Support\AccessGuard;
use App\Modules\Companies\Support\WorkspaceQueries;
use App\Modules\Identity\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Rôles système et personnalisés, avec la matrice des permissions. */
final class RolesIndex
{
    public function __invoke(Request $request, WorkspaceQueries $queries, AccessGuard $guard): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        $counts = $queries->roleCounts();

        return Inertia::render('workspace/roles/Index', [
            'roles' => $queries->roles()->map(fn (Role $r) => WorkspaceQueries::presentRole($r, $counts[$r->id] ?? 0))->values(),
            'catalog' => collect(PermissionCatalog::RESOURCES)->map(fn (array $def, string $resource) => [
                'resource' => $resource,
                'label' => $def['label'],
                'group' => $def['group'],
                'available' => $def['available'],
                'actions' => collect($def['actions'])->map(fn (string $a) => ['permission' => "{$resource}.{$a}", 'action' => $a, 'label' => PermissionCatalog::ACTIONS[$a]])->values(),
            ])->values(),
            // Permissions que l'acteur peut déléguer (toutes pour le propriétaire).
            'delegable' => $guard->isOwner($actor, $queries->companyId()) ? PermissionCatalog::all() : $guard->permissionsOf($actor, $queries->companyId())->values()->all(),
        ]);
    }
}
