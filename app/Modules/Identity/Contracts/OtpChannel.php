<?php

declare(strict_types=1);

namespace App\Modules\Identity\Contracts;

use App\Modules\Identity\Exceptions\OtpDeliveryUnavailable;

/**
 * Canal d'envoi des messages à usage unique (SMS, WhatsApp…).
 * Les fournisseurs réels (Orange, Twilio, WhatsApp Business…) implémenteront
 * ce contrat ; aucun envoi n'est simulé en production.
 */
interface OtpChannel
{
    public function isAvailable(): bool;

    /**
     * @param  string  $to  numéro au format E.164
     *
     * @throws OtpDeliveryUnavailable
     */
    public function send(string $to, string $message): void;

    public function name(): string;
}
