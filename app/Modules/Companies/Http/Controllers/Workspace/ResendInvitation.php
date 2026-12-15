<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Workspace;

use App\Modules\Companies\Support\WorkspaceAction;
use App\Modules\Companies\Support\WorkspaceQueries;
use App\Modules\Identity\Actions\Invitations\ResendInvitation as ResendInvitationAction;
use App\Modules\Identity\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class ResendInvitation
{
    public function __invoke(Request $request, int $invitation, WorkspaceQueries $queries, ResendInvitationAction $resend): RedirectResponse
    {
        $i = $queries->invitation($invitation);
        /** @var User $actor */
        $actor = $request->user();

        return WorkspaceAction::run(fn () => $resend->handle($i, $actor), 'Invitation relancée : un nouveau lien a été envoyé.');
    }
}
