<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Account;

use App\Modules\Identity\Actions\Profile\UpdateProfile as UpdateProfileAction;
use App\Modules\Identity\Http\Requests\UpdateProfileRequest;
use App\Modules\Identity\Models\User;
use Illuminate\Http\RedirectResponse;

final class UpdateProfile
{
    public function __invoke(UpdateProfileRequest $request, UpdateProfileAction $update): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $update->handle($user, $request->validated());

        return back()->with('success', 'Profil mis à jour.');
    }
}
