<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Account;

use App\Modules\Identity\Actions\Profile\UpdateProfile;
use App\Modules\Identity\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class UpdateAvatar
{
    public function __invoke(Request $request, UpdateProfile $profile): RedirectResponse
    {
        $request->validate(['avatar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048', 'dimensions:min_width=64,min_height=64,max_width=4000,max_height=4000']]);

        /** @var User $user */
        $user = $request->user();
        $profile->updateAvatar($user, $request->file('avatar'));

        return back()->with('success', 'Photo de profil mise à jour.');
    }
}
