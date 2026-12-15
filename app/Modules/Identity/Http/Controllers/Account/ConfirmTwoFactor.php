<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Account;

use App\Modules\Identity\Actions\TwoFactor\ManageTwoFactor;
use App\Modules\Identity\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class ConfirmTwoFactor
{
    public function __invoke(Request $request, ManageTwoFactor $manage): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:10']]);

        /** @var User $user */
        $user = $request->user();
        $codes = $manage->confirm($user, (string) $request->input('code'));

        if ($codes === null) {
            throw ValidationException::withMessages(['code' => 'Code invalide. Vérifiez l\'heure de votre téléphone et réessayez.']);
        }

        return back()->with('success', 'Double authentification activée.')->with('recoveryCodes', $codes);
    }
}
