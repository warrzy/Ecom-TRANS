<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Auth;

use App\Modules\Identity\Actions\Auth\CompleteLogin;
use App\Modules\Identity\Actions\Invitations\AcceptInvitation as AcceptInvitationAction;
use App\Modules\Identity\Http\Requests\AcceptInvitationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

final class AcceptInvitation
{
    public function __invoke(AcceptInvitationRequest $request, string $token, AcceptInvitationAction $accept, CompleteLogin $login): RedirectResponse
    {
        $invitation = $accept->find($token);

        if ($invitation === null) {
            throw ValidationException::withMessages(['token' => AcceptInvitationAction::message('missing')]);
        }

        try {
            /** @var array{first_name: string, last_name: string, password: string} $data */
            $data = $request->safe()->only(['first_name', 'last_name', 'password']);
            $user = $accept->handle($invitation, $data);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages(['token' => $e->getMessage()]);
        }

        $login->handle($request, $user, false);

        return redirect()->route('space')->with('success', "Bienvenue ! Votre compte est activé et rattaché à {$invitation->company->name}.");
    }
}
