<?php

declare(strict_types=1);

namespace App\Modules\Identity\Enums;

enum CodePurpose: string
{
    case PhoneVerification = 'phone_verification';
    case PasswordReset = 'password_reset';
}
