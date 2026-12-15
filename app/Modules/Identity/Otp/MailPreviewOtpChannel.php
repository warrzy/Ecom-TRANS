<?php

declare(strict_types=1);

namespace App\Modules\Identity\Otp;

use App\Modules\Identity\Contracts\OtpChannel;
use Illuminate\Support\Facades\Mail;

/** Développement : envoie l'aperçu du SMS par e-mail (Mailpit). Refusé en production. */
final class MailPreviewOtpChannel implements OtpChannel
{
    public function __construct(private readonly string $address) {}

    public function isAvailable(): bool
    {
        return true;
    }

    public function send(string $to, string $message): void
    {
        Mail::raw($message, fn ($mail) => $mail->to($this->address)->subject("[SMS simulé] {$to}"));
    }

    public function name(): string
    {
        return 'mail';
    }
}
