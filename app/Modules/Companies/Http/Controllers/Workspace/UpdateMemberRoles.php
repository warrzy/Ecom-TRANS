<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Workspace;

use App\Modules\Companies\Actions\Members\AssignMemberRoles;
use App\Modules\Companies\Support\WorkspaceAction;
use App\Modules\Companies\Support\WorkspaceQueries;
use App\Modules\Identity\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class UpdateMemberRoles
{
    public function __invoke(Request $request, int $membership, WorkspaceQueries $queries, AssignMemberRoles $assign): RedirectResponse
    {
        $data = $request->validate(['roles' => ['required', 'array', 'min:1', 'max:10'], 'roles.*' => ['integer']]);
        $m = $queries->membership($membership);
        /** @var User $actor */
        $actor = $request->user();

        return WorkspaceAction::run(fn () => $assign->handle($actor, $m, array_values(array_map(fn (mixed $id): int => (int) $id, $data['roles']))), "Rôles de {$m->user->full_name} mis à jour.");
    }
}
