<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Workspace;

use App\Modules\Audit\Models\AuditLog;
use App\Modules\Companies\Access\PermissionCatalog;
use App\Modules\Companies\Models\Role;
use App\Modules\Companies\Support\AccessGuard;
use App\Modules\Companies\Support\AuditPresenter;
use App\Modules\Companies\Support\WorkspaceQueries;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Fiche d'un collaborateur : fonction, rôles, permissions effectives, historique. */
final class MemberShow
{
    public function __invoke(Request $request, int $membership, WorkspaceQueries $queries, AccessGuard $guard): Response
    {
        $m = $queries->membership($membership);
        $actor = $request->user();
        $roles = $guard->rolesOf($m->user_id, $m->company_id);
        $effective = $guard->permissionsOf($m->user, $m->company_id);

        return Inertia::render('workspace/members/Show', [
            'member' => $queries->presentMember($m, $guard, $roles),
            'isSelf' => $actor?->id === $m->user_id,
            'effectivePermissions' => collect(PermissionCatalog::RESOURCES)->map(fn (array $def, string $resource) => [
                'resource' => $resource,
                'label' => $def['label'],
                'available' => $def['available'],
                'actions' => collect($def['actions'])->filter(fn (string $a) => $effective->contains("{$resource}.{$a}"))->map(fn (string $a) => PermissionCatalog::ACTIONS[$a])->values(),
            ])->filter(fn (array $row) => $row['actions']->isNotEmpty())->values(),
            'assignableRoles' => $queries->roles()->map(fn (Role $r) => WorkspaceQueries::presentRole($r))->values(),
            'history' => $request->user()?->can('audit.view')
                ? AuditLog::query()->with('actor')
                    ->where(fn (Builder $q) => $q->where(fn (Builder $s) => $s->where('subject_type', 'company_membership')->where('subject_id', $m->id))
                        ->orWhereRaw("properties->>'member_id' = ?", [(string) $m->user_id]))
                    ->latest('id')->limit(30)->get()->map(fn (AuditLog $l) => AuditPresenter::present($l))->values()
                : null,
        ]);
    }
}
