<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Mail;

use Illuminate\Notifications\Messages\MailMessage;

/** E-mail de test envoyé depuis /super-admin à l'administrateur lui-même (notifyNow : résultat immédiat). */
final class TestMailNotification extends TransproMailNotification
{
    public function __construct(private readonly string $host) {}

    public function template(): string
    {
        return 'platform.smtp_test';
    }

    protected function message(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Test de configuration e-mail — TRANSPRO')
            ->greeting('Bonjour,')
            ->line("Cet e-mail confirme que TRANSPRO peut envoyer des messages via {$this->host}.")
            ->line('Vérifiez sa présence dans la boîte de réception (et non dans les indésirables) ainsi que l’affichage du modèle.');
    }
}
