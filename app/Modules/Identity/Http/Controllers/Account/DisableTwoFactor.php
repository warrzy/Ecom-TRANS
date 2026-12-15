<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Account;

use App\Modules\Identity\Actions\TwoFactor\ManageTwoFactor;
use App\Modules\Identity\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Protégé par la confirmation du mot de passe (middleware password.confirm). */
final class DisableTwoFactor
{
    public function __invoke(Request $request, ManageTwoFactor $manage): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        if ($user->requiresTwoFactor() && $user->hasTwoFactorEnabled()) {
            return back()->with('error', 'La double authentification est obligatoire pour votre type de compte et ne peut pas être désactivée.');
        }

        $manage->disable($user);

        return back()->with('success', 'Double authentification désactivée.');
    }
}
