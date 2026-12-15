<?php

declare(strict_types=1);

namespace App\Modules\Identity\Otp;

use App\Modules\Identity\Contracts\OtpChannel;

/** Tests unitaires : conserve les messages en mémoire. */
final class ArrayOtpChannel implements OtpChannel
{
    /** @var list<array{to: string, message: string}> */
    public array $messages = [];

    public function isAvailable(): bool
    {
        return true;
    }

    public function send(string $to, string $message): void
    {
        $this->messages[] = ['to' => $to, 'message' => $message];
    }

    public function name(): string
    {
        return 'array';
    }

    public function lastCodeFor(string $to): ?string
    {
        foreach (array_reverse($this->messages) as $m) {
            if ($m['to'] === $to && preg_match('/\b(\d{6})\b/', $m['message'], $match)) {
                return $match[1];
            }
        }

        return null;
    }
}
