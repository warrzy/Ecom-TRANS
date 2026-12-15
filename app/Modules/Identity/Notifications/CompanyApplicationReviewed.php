<?php

declare(strict_types=1);

namespace App\Modules\Identity\Notifications;

use App\Modules\Identity\Enums\ApplicationStatus;
use App\Modules\Identity\Models\CompanyApplication;
use App\Modules\Notifications\Mail\TransproMailNotification;
use Illuminate\Notifications\Messages\MailMessage;

/** Validation ou refus d'une compagnie par ECOM TOUCH. */
final class CompanyApplicationReviewed extends TransproMailNotification
{
    public function __construct(private readonly CompanyApplication $application) {}

    public function template(): string
    {
        return $this->application->status === ApplicationStatus::Approved ? 'company.approved' : 'company.rejected';
    }

    public function dedupeKey(object $notifiable): string
    {
        return 'company-application-reviewed:'.$this->application->id;
    }

    public function companyId(): ?int
    {
        return $this->application->company_id;
    }

    protected function message(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->greeting('Bonjour,');

        if ($this->application->status === ApplicationStatus::Approved) {
            return $mail->subject('Votre compagnie est activée — TRANSPRO')
                ->line("La compagnie « {$this->application->company_name} » est validée. Vous pouvez désormais vous connecter et inviter votre équipe.")
                ->action('Se connecter', route('login'))
                ->line('Pour votre sécurité, la double authentification vous sera demandée à la première connexion.');
        }

        return $mail->subject("Votre demande d'inscription — TRANSPRO")
            ->line("Nous ne pouvons pas donner suite à la demande de « {$this->application->company_name} ».")
            ->line('Motif : '.($this->application->rejection_reason ?? 'non précisé'));
    }
}
