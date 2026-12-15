<?php

declare(strict_types=1);

namespace App\Modules\Identity\Otp;

use App\Modules\Identity\Contracts\OtpChannel;

/**
 * Développement et tests E2E : écrit le dernier message de chaque numéro dans
 * storage/framework/otp-outbox (hors des journaux). Refusé en production.
 */
final class FileOtpChannel implements OtpChannel
{
    public function __construct(private readonly string $directory) {}

    public function isAvailable(): bool
    {
        return true;
    }

    public function send(string $to, string $message): void
    {
        if (! is_dir($this->directory)) {
            mkdir($this->directory, 0700, true);
        }

        file_put_contents($this->directory.'/'.ltrim($to, '+').'.txt', $message, LOCK_EX);
    }

    public function name(): string
    {
        return 'file';
    }
}
