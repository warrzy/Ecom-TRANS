<?php

declare(strict_types=1);

namespace App\Modules\Identity\Notifications;

use App\Modules\Notifications\Mail\TransproMailNotification;
use Illuminate\Notifications\Messages\MailMessage;

/** Bienvenue : création d'un compte voyageur ou activation d'un compte invité. */
final class WelcomeNotification extends TransproMailNotification
{
    public function __construct(private readonly string $context = 'traveler', private readonly ?string $companyName = null) {}

    public function template(): string
    {
        return $this->context === 'activation' ? 'account.activated' : 'account.welcome';
    }

    public function dedupeKey(object $notifiable): string
    {
        return 'welcome:'.$this->context.':'.(method_exists($notifiable, 'getKey') ? (string) $notifiable->getKey() : '');
    }

    protected function message(object $notifiable): MailMessage
    {
        $mail = (new MailMessage)->subject('Bienvenue sur TRANSPRO')->greeting('Bienvenue sur TRANSPRO,');

        if ($this->context === 'activation') {
            return $mail->line("Votre compte est activé et rattaché à {$this->companyName}.")
                ->action('Ouvrir mon espace', route('space'))
                ->line('Vos droits dépendent de la fonction que votre compagnie vous a attribuée.');
        }

        return $mail->line('Votre compte voyageur est créé. Vous pourrez réserver vos billets et suivre vos colis auprès des compagnies partenaires.')
            ->action('Ouvrir mon espace', route('space'));
    }
}
