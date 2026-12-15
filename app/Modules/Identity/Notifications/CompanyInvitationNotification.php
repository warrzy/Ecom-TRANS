<?php

declare(strict_types=1);

namespace App\Modules\Identity\Notifications;

use App\Modules\Identity\Models\CompanyInvitation;
use App\Modules\Notifications\Mail\TransproMailNotification;
use Illuminate\Notifications\Messages\MailMessage;

/** Invitation d'un collaborateur (lien personnel, à usage unique). */
final class CompanyInvitationNotification extends TransproMailNotification
{
    public function __construct(private readonly CompanyInvitation $invitation, private readonly string $url) {}

    public function template(): string
    {
        return 'member.invitation';
    }

    /** Une relance génère un nouveau lien : la clé suit l'empreinte du jeton. */
    public function dedupeKey(object $notifiable): string
    {
        return 'invitation:'.$this->invitation->id.':'.substr($this->invitation->token_hash, 0, 16);
    }

    public function companyId(): int
    {
        return $this->invitation->company_id;
    }

    protected function message(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Invitation à rejoindre {$this->invitation->company->name} sur TRANSPRO")
            ->greeting('Bonjour,')
            ->line("{$this->invitation->company->name} vous invite à rejoindre son espace TRANSPRO en tant que {$this->invitation->role->label()}.")
            ->action('Accepter l’invitation', $this->url)
            ->line('Cette invitation expire le '.$this->invitation->expires_at->translatedFormat('j F Y').'. Si vous avez déjà un compte TRANSPRO, connectez-vous puis ouvrez ce lien.');
    }
}
