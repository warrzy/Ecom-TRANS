<?php

declare(strict_types=1);

namespace App\Modules\Identity\Notifications;

use App\Modules\Notifications\Mail\TagsTransproMail;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

final class VerifyEmailNotification extends VerifyEmail implements ShouldQueue
{
    use Queueable, TagsTransproMail;

    public function toMail($notifiable): MailMessage
    {
        return $this->tagMail((new MailMessage)
            ->subject('Confirmez votre adresse e-mail — TRANSPRO')
            ->greeting('Bonjour,')
            ->line('Merci de confirmer votre adresse e-mail pour sécuriser votre compte TRANSPRO.')
            ->action('Confirmer mon adresse', $this->verificationUrl($notifiable))
            ->line('Ce lien expire dans 60 minutes. Si vous n\'êtes pas à l\'origine de cette inscription, ignorez ce message.')
            ->salutation('L\'équipe TRANSPRO'), 'account.verify_email');
    }
}
