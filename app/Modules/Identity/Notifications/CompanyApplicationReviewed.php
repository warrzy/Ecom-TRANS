<?php

declare(strict_types=1);

namespace App\Modules\Identity\Notifications;

use App\Modules\Identity\Enums\ApplicationStatus;
use App\Modules\Identity\Models\CompanyApplication;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class CompanyApplicationReviewed extends Notification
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
        $mail = (new MailMessage)->greeting('Bonjour,')->salutation('L\'équipe ECOM TOUCH');

        if ($this->application->status === ApplicationStatus::Approved) {
            return $mail->subject('Votre compagnie est activée — ECOM TRANS')
                ->line("La compagnie « {$this->application->company_name} » est validée. Vous pouvez désormais vous connecter.")
                ->action('Se connecter', route('login'));
        }

        return $mail->subject('Votre demande d\'inscription — ECOM TRANS')
            ->line("Nous ne pouvons pas donner suite à la demande de « {$this->application->company_name} ».")
            ->line('Motif : '.($this->application->rejection_reason ?? 'non précisé'));
    }
}
