<?php

declare(strict_types=1);

namespace App\Modules\Identity\Notifications;

use App\Modules\Identity\Models\CompanyInvitation;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

final class CompanyInvitationNotification extends Notification
{
    public function __construct(private readonly CompanyInvitation $invitation, private readonly string $url) {}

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
            ->subject("Invitation à rejoindre {$this->invitation->company->name} sur ECOM TRANS")
            ->greeting('Bonjour,')
            ->line("{$this->invitation->company->name} vous invite à rejoindre son espace ECOM TRANS en tant que {$this->invitation->role->label()}.")
            ->action('Activer mon compte', $this->url)
            ->line('Cette invitation expire le '.$this->invitation->expires_at->translatedFormat('j F Y').'.')
            ->salutation('L\'équipe ECOM TRANS');
    }
}
