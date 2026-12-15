<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Account;

use App\Modules\Core\Enums\Country;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\PhoneNumbers;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

final class ProfilePage
{
    public function __invoke(Request $request, PhoneNumbers $phones): Response
    {
        /** @var User $user */
        $user = $request->user();

        return Inertia::render('account/Profile', [
            'profile' => [
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'email_verified' => $user->email_verified_at !== null,
                'phone' => $user->phone,
                'phone_verified' => $user->phone_verified_at !== null,
                'country_code' => $user->country_code,
                'city' => $user->city,
                'locale' => $user->locale,
                'timezone' => $user->timezone,
                'avatar_url' => $user->avatar_url,
                'preferences' => $user->resolvedPreferences(),
            ],
            'countries' => Country::options(),
            'phoneCountries' => $phones->options(),
            'timezones' => array_values(array_filter(\DateTimeZone::listIdentifiers(), fn (string $tz) => str_starts_with($tz, 'Africa/') || str_starts_with($tz, 'Europe/') || $tz === 'UTC')),
        ]);
    }
}
