<?php

declare(strict_types=1);

namespace App\Modules\Identity\Notifications;

use App\Modules\Identity\Models\CompanyApplication;
use App\Modules\Notifications\Mail\TransproMailNotification;
use Illuminate\Notifications\Messages\MailMessage;

/** Confirmation d'inscription d'une compagnie (demande reçue). */
final class CompanyApplicationReceived extends TransproMailNotification
{
    public function __construct(private readonly CompanyApplication $application) {}

    public function template(): string
    {
        return 'company.application_received';
    }

    public function dedupeKey(object $notifiable): string
    {
        return 'company-application-received:'.$this->application->id;
    }

    protected function message(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Demande d'inscription reçue — TRANSPRO")
            ->greeting('Bonjour,')
            ->line("Nous avons bien reçu la demande d'inscription de « {$this->application->company_name} ».")
            ->line("L'équipe ECOM TOUCH va l'examiner ; vous recevrez un e-mail dès que votre espace compagnie sera activé.");
    }
}
