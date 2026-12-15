<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Api;

use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\PhoneNumbers;

/** Représentation publique d'un utilisateur dans l'API (aucun secret). */
final class UserResource
{
    /**
     * @return array<string, mixed>
     */
    public static function make(User $user): array
    {
        return [
            'id' => $user->uuid,
            'first_name' => $user->first_name,
            'last_name' => $user->last_name,
            'full_name' => $user->full_name,
            'email' => $user->email,
            'email_verified' => $user->email === null || $user->email_verified_at !== null,
            'phone' => $user->phone,
            'phone_display' => app(PhoneNumbers::class)->display($user->phone),
            'phone_verified' => $user->phone === null || $user->phone_verified_at !== null,
            'avatar_url' => $user->avatar_url,
            'account_type' => $user->account_type->value,
            'country_code' => $user->country_code,
            'city' => $user->city,
            'locale' => $user->locale,
            'timezone' => $user->timezone,
            'two_factor_enabled' => $user->hasTwoFactorEnabled(),
            'two_factor_required' => $user->requiresTwoFactor(),
            'platform_role' => $user->platformRole()?->value,
            'preferences' => $user->resolvedPreferences(),
        ];
    }
}
