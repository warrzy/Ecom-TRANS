<?php

declare(strict_types=1);

namespace App\Modules\Identity\Otp;

use App\Modules\Identity\Contracts\OtpChannel;
use App\Modules\Identity\Exceptions\OtpDeliveryUnavailable;

/** Aucun fournisseur configuré : aucun envoi, jamais de succès simulé. */
final class NullOtpChannel implements OtpChannel
{
    public function isAvailable(): bool
    {
        return false;
    }

    public function send(string $to, string $message): void
    {
        throw new OtpDeliveryUnavailable;
    }

    public function name(): string
    {
        return 'null';
    }
}
