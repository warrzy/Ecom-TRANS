<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Account;

use App\Modules\Identity\Actions\Profile\UpdateProfile;
use App\Modules\Identity\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class DeleteAvatar
{
    public function __invoke(Request $request, UpdateProfile $profile): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $profile->updateAvatar($user, null);

        return back()->with('success', 'Photo de profil supprimée.');
    }
}
