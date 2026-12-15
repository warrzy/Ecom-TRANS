<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Account;

use App\Modules\Identity\Actions\Profile\UpdatePassword as UpdatePasswordAction;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\PasswordPolicy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class UpdatePassword
{
    public function __invoke(Request $request, UpdatePasswordAction $update): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', 'different:current_password', PasswordPolicy::rule()],
        ], ['current_password.current_password' => 'Le mot de passe actuel est incorrect.', 'password.different' => 'Le nouveau mot de passe doit être différent de l\'actuel.']);

        /** @var User $user */
        $user = $request->user();
        $update->handle($request, $user, (string) $request->input('password'));

        return back()->with('success', 'Mot de passe modifié. Vos autres appareils ont été déconnectés.');
    }
}
