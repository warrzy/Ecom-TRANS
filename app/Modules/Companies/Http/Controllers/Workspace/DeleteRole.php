<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Workspace;

use App\Modules\Companies\Actions\Roles\DeleteCustomRole;
use App\Modules\Companies\Support\WorkspaceAction;
use App\Modules\Companies\Support\WorkspaceQueries;
use App\Modules\Identity\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class DeleteRole
{
    public function __invoke(Request $request, int $role, WorkspaceQueries $queries, DeleteCustomRole $delete): RedirectResponse
    {
        $r = $queries->role($role);
        /** @var User $actor */
        $actor = $request->user();

        return WorkspaceAction::run(fn () => $delete->handle($actor, $queries->companyId(), $r), 'Rôle supprimé.');
    }
}
