<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Auth;

use App\Modules\Identity\Actions\Profile\VerifyPhone as VerifyPhoneAction;
use App\Modules\Identity\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

final class VerifyPhone
{
    public function __invoke(Request $request, VerifyPhoneAction $verify): RedirectResponse
    {
        $request->validate(['code' => ['required', 'string', 'max:10']]);

        /** @var User $user */
        $user = $request->user();

        if (! $verify->handle($user, (string) $request->input('code'))) {
            throw ValidationException::withMessages(['code' => 'Code invalide ou expiré.']);
        }

        return redirect()->route('space')->with('success', 'Votre numéro de téléphone est vérifié.');
    }
}
