<?php

declare(strict_types=1);

namespace App\Modules\Identity\Notifications;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Notifications\Messages\MailMessage;

final class VerifyEmailNotification extends VerifyEmail
{
    public function toMail($notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Confirmez votre adresse e-mail — ECOM TRANS')
            ->greeting('Bonjour,')
            ->line('Merci de confirmer votre adresse e-mail pour sécuriser votre compte ECOM TRANS.')
            ->action('Confirmer mon adresse', $this->verificationUrl($notifiable))
            ->line('Ce lien expire dans 60 minutes. Si vous n\'êtes pas à l\'origine de cette inscription, ignorez ce message.')
            ->salutation('L\'équipe ECOM TRANS');
    }
}
