<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Auth;

use App\Modules\Companies\Support\ActiveCompany;
use App\Modules\Identity\Actions\Invitations\AcceptInvitation as AcceptInvitationAction;
use App\Modules\Identity\Actions\Invitations\JoinCompany;
use App\Modules\Identity\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

final class JoinCompanyWithInvitation
{
    public function __invoke(Request $request, string $token, AcceptInvitationAction $accept, JoinCompany $join, ActiveCompany $active): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $invitation = $accept->find($token) ?? throw ValidationException::withMessages(['token' => AcceptInvitationAction::message('missing')]);

        try {
            $membership = $join->handle($invitation, $user);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['token' => $e->getMessage()]);
        }

        $active->switch($user, $membership->company, $request->session());

        return redirect()->route('space')->with('success', "Vous avez rejoint {$membership->company->name}.");
    }
}
