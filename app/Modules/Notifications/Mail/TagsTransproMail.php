<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Mail;

use Illuminate\Notifications\Messages\MailMessage;
use Symfony\Component\Mime\Email;

/** Ajoute les en-têtes internes de journalisation à un e-mail (retirés avant envoi). */
trait TagsTransproMail
{
    protected function tagMail(MailMessage $message, string $template, ?string $dedupe = null, ?int $companyId = null): MailMessage
    {
        return $message->withSymfonyMessage(function (Email $email) use ($template, $dedupe, $companyId): void {
            $headers = $email->getHeaders();
            $headers->addTextHeader(TransproMailNotification::HEADER_TEMPLATE, $template);
            if ($dedupe !== null) {
                $headers->addTextHeader(TransproMailNotification::HEADER_DEDUPE, $dedupe);
            }
            if ($companyId !== null) {
                $headers->addTextHeader(TransproMailNotification::HEADER_COMPANY, (string) $companyId);
            }
        });
    }
}
