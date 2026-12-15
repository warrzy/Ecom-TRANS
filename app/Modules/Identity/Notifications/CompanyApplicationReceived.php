<?php

declare(strict_types=1);

namespace App\Modules\Identity\Notifications;

use App\Modules\Identity\Models\CompanyApplication;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class CompanyApplicationReceived extends Notification
{
    public function __construct(private readonly CompanyApplication $application) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Demande d\'inscription reçue — ECOM TRANS')
            ->greeting('Bonjour,')
            ->line("Nous avons bien reçu la demande d'inscription de « {$this->application->company_name} ».")
            ->line('Notre équipe va l\'examiner ; vous recevrez un e-mail dès que votre espace compagnie sera activé.')
            ->salutation('L\'équipe ECOM TOUCH');
    }
}
