<?php

declare(strict_types=1);

namespace App\Modules\Identity\Notifications;

use App\Modules\Notifications\Mail\TagsTransproMail;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;

final class ResetPasswordNotification extends ResetPassword implements ShouldQueue
{
    use Queueable, TagsTransproMail;

    public function toMail($notifiable): MailMessage
    {
        $minutes = (int) config('auth.passwords.users.expire', 60);

        return $this->tagMail((new MailMessage)
            ->subject('Réinitialisation de votre mot de passe — TRANSPRO')
            ->greeting('Bonjour,')
            ->line('Vous avez demandé à réinitialiser le mot de passe de votre compte TRANSPRO.')
            ->action('Choisir un nouveau mot de passe', $this->resetUrl($notifiable))
            ->line("Ce lien est utilisable une seule fois et expire dans {$minutes} minutes.")
            ->line('Si vous n\'êtes pas à l\'origine de cette demande, ignorez ce message : votre mot de passe reste inchangé.')
            ->salutation('L\'équipe TRANSPRO'), 'account.password_reset');
    }
}
