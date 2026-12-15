<?php

declare(strict_types=1);

namespace App\Modules\Identity\Support;

use App\Modules\Identity\Enums\CodePurpose;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Models\VerificationCode;

/**
 * Codes numériques à usage unique : expiration, nombre d'essais limité,
 * stockage par empreinte HMAC, invalidation des codes précédents.
 */
final class VerificationCodes
{
    public function issue(User $user, CodePurpose $purpose, string $destination): string
    {
        VerificationCode::query()
            ->where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);

        $length = (int) config('identity.codes.length', 6);
        $code = str_pad((string) random_int(0, 10 ** $length - 1), $length, '0', STR_PAD_LEFT);

        VerificationCode::query()->create([
            'user_id' => $user->id,
            'purpose' => $purpose,
            'destination' => $destination,
            'code_hash' => self::hash($code),
            'expires_at' => now()->addMinutes((int) config('identity.codes.ttl_minutes', 10)),
        ]);

        return $code;
    }

    public function verify(User $user, CodePurpose $purpose, string $code, ?string $destination = null): bool
    {
        $record = VerificationCode::query()
            ->where('user_id', $user->id)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->when($destination, fn ($q) => $q->where('destination', $destination))
            ->latest('id')
            ->first();

        if ($record === null || ! $record->isUsable()) {
            return false;
        }

        $record->increment('attempts');

        if (! hash_equals($record->code_hash, self::hash(preg_replace('/\D/', '', $code) ?? ''))) {
            return false;
        }

        $record->forceFill(['consumed_at' => now()])->save();

        return true;
    }

    private static function hash(string $code): string
    {
        return hash_hmac('sha256', $code, (string) config('app.key'));
    }
}
