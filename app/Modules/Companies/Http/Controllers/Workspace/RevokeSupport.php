<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Workspace;

use App\Modules\Companies\Actions\Support\RevokeSupportAccess;
use App\Modules\Companies\Support\WorkspaceAction;
use App\Modules\Companies\Support\WorkspaceQueries;
use App\Modules\Identity\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class RevokeSupport
{
    public function __invoke(Request $request, int $membership, WorkspaceQueries $queries, RevokeSupportAccess $revoke): RedirectResponse
    {
        $m = $queries->membership($membership);
        /** @var User $actor */
        $actor = $request->user();

        return WorkspaceAction::run(fn () => $revoke->handle($actor, $m), 'Accès support retiré.');
    }
}
