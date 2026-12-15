<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions\Auth;

use App\Modules\Identity\Models\User;

final readonly class LoginResult
{
    private function __construct(public string $outcome, public ?User $user = null, public ?string $message = null) {}

    public static function success(User $user): self
    {
        return new self('success', $user);
    }

    public static function twoFactor(User $user): self
    {
        return new self('two_factor', $user);
    }

    public static function failed(string $message): self
    {
        return new self('failed', null, $message);
    }

    public static function inactive(User $user, string $message): self
    {
        return new self('inactive', $user, $message);
    }
}
