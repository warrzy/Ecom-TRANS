<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Mail;

use App\Modules\Notifications\Models\EmailLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;
use Throwable;

/**
 * Base des e-mails transactionnels TRANSPRO :
 *  - mis en file (Redis/Horizon), 3 tentatives espacées ;
 *  - modèle et compagnie tracés dans le journal (en-têtes internes retirés avant envoi) ;
 *  - anti-doublon : une même clé n'est envoyée qu'une fois dans la fenêtre définie.
 */
abstract class TransproMailNotification extends Notification implements ShouldQueue
{
    use Queueable, TagsTransproMail;

    public const HEADER_TEMPLATE = 'X-Transpro-Template';

    public const HEADER_DEDUPE = 'X-Transpro-Dedupe';

    public const HEADER_COMPANY = 'X-Transpro-Company';

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [60, 300, 900];

    /** Identifiant du modèle (journal, tests). */
    abstract public function template(): string;

    abstract protected function message(object $notifiable): MailMessage;

    /** Clé anti-doublon (null = aucun contrôle). */
    public function dedupeKey(object $notifiable): ?string
    {
        return null;
    }

    public function companyId(): ?int
    {
        return null;
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return $this->tagMail($this->message($notifiable)->salutation("L'équipe TRANSPRO"), $this->template(), $this->dedupeKey($notifiable), $this->companyId());
    }

    /** Échec définitif après toutes les tentatives : tracé, sans contenu ni secret. */
    public function failed(Throwable $e): void
    {
        EmailLog::query()->create([
            'uuid' => (string) Str::uuid7(),
            'company_id' => $this->companyId(),
            'template' => $this->template(),
            'recipient' => 'inconnu',
            'status' => 'failed',
            'attempts' => $this->tries,
            'error' => mb_substr($e->getMessage(), 0, 500),
        ]);
    }
}
