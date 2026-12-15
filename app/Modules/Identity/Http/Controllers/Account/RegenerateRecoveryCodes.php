<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Account;

use App\Modules\Identity\Actions\TwoFactor\ManageTwoFactor;
use App\Modules\Identity\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class RegenerateRecoveryCodes
{
    public function __invoke(Request $request, ManageTwoFactor $manage): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->hasTwoFactorEnabled()) {
            return back();
        }

        return back()->with('success', 'Nouveaux codes de récupération générés ; les anciens ne fonctionnent plus.')->with('recoveryCodes', $manage->regenerateRecoveryCodes($user));
    }
}
