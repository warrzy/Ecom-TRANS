<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Workspace;

use App\Modules\Companies\Support\WorkspaceAction;
use App\Modules\Companies\Support\WorkspaceQueries;
use App\Modules\Identity\Actions\Invitations\RevokeInvitation as RevokeInvitationAction;
use App\Modules\Identity\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class RevokeInvitation
{
    public function __invoke(Request $request, int $invitation, WorkspaceQueries $queries, RevokeInvitationAction $revoke): RedirectResponse
    {
        $i = $queries->invitation($invitation);
        /** @var User $actor */
        $actor = $request->user();

        return WorkspaceAction::run(fn () => $revoke->handle($i, $actor), 'Invitation annulée.');
    }
}
