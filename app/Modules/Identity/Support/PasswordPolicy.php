<?php

declare(strict_types=1);

namespace App\Modules\Identity\Support;

use Illuminate\Validation\Rules\Password;

final class PasswordPolicy
{
    public static function rule(): Password
    {
        $rule = Password::min((int) config('identity.passwords.min', 10))->letters()->mixedCase()->numbers();

        return config('identity.passwords.check_compromised') ? $rule->uncompromised() : $rule;
    }
}
