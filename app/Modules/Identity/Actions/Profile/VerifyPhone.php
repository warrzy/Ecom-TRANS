<?php

declare(strict_types=1);

namespace App\Modules\Identity\Actions\Profile;

use App\Modules\Identity\Enums\CodePurpose;
use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\SecurityLog;
use App\Modules\Identity\Support\VerificationCodes;

final class VerifyPhone
{
    public function __construct(private readonly VerificationCodes $codes, private readonly SecurityLog $log) {}

    public function handle(User $user, string $code): bool
    {
        if ($user->phone === null || ! $this->codes->verify($user, CodePurpose::PhoneVerification, $code, $user->phone)) {
            return false;
        }

        $user->forceFill(['phone_verified_at' => now()])->save();
        $this->log->record(SecurityEventType::PhoneVerified, $user);

        return true;
    }
}
