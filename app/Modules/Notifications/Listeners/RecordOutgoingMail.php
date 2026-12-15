<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Listeners;

use App\Modules\Notifications\Mail\TransproMailNotification;
use App\Modules\Notifications\Models\EmailLog;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Str;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/**
 * Journal et anti-doublon des e-mails. Les en-têtes internes (modèle, clé,
 * compagnie) sont retirés avant l'envoi ; seul un identifiant opaque de
 * journal accompagne le message.
 */
final class RecordOutgoingMail
{
    public const DEDUPE_WINDOW_MINUTES = 10;

    /** Retourner false annule l'envoi (doublon). */
    public function sending(MessageSending $event): bool
    {
        $email = $event->message;
        $headers = $email->getHeaders();
        $template = $headers->get(TransproMailNotification::HEADER_TEMPLATE)?->getBodyAsString() ?? 'autre';
        $dedupe = $headers->get(TransproMailNotification::HEADER_DEDUPE)?->getBodyAsString();
        $company = $headers->get(TransproMailNotification::HEADER_COMPANY)?->getBodyAsString();
        foreach ([TransproMailNotification::HEADER_TEMPLATE, TransproMailNotification::HEADER_DEDUPE, TransproMailNotification::HEADER_COMPANY] as $name) {
            $headers->remove($name);
        }

        $recipient = $this->recipient($email);
        $duplicate = $dedupe !== null && EmailLog::query()
            ->where('dedupe_key', $dedupe)->whereIn('status', ['sending', 'sent'])
            ->where('created_at', '>=', now()->subMinutes(self::DEDUPE_WINDOW_MINUTES))->exists();

        $log = EmailLog::query()->create([
            'uuid' => (string) Str::uuid7(),
            'company_id' => is_numeric($company) ? (int) $company : null,
            'template' => $template,
            'recipient' => $recipient,
            'subject' => Str::limit((string) $email->getSubject(), 185, ''),
            'status' => $duplicate ? 'suppressed' : 'sending',
            'dedupe_key' => $dedupe,
            'mailer' => (string) config('mail.default'),
        ]);

        if ($duplicate) {
            return false;
        }

        $headers->addTextHeader('X-Transpro-Log', $log->uuid);

        return true;
    }

    public function sent(MessageSent $event): void
    {
        $original = $event->sent->getOriginalMessage();
        if (! $original instanceof Email) {
            return;
        }
        $uuid = $original->getHeaders()->get('X-Transpro-Log')?->getBodyAsString();
        if ($uuid !== null) {
            EmailLog::query()->where('uuid', $uuid)->update(['status' => 'sent', 'sent_at' => now(), 'message_id' => Str::limit($event->sent->getMessageId(), 185, '')]);
        }
    }

    private function recipient(Email $email): string
    {
        $to = array_map(fn (Address $a): string => $a->getAddress(), $email->getTo());

        return Str::limit(implode(', ', $to), 185, '');
    }
}
