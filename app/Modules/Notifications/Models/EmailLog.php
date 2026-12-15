<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Trace d'un e-mail transactionnel. Table de plateforme (non soumise au scope
 * tenant) : toujours filtrée explicitement par compagnie quand elle est
 * consultée par une compagnie.
 *
 * @property int $id
 * @property string $uuid
 * @property int|null $company_id
 * @property string $template
 * @property string $recipient
 * @property string|null $subject
 * @property string $status
 * @property string|null $dedupe_key
 * @property string|null $message_id
 * @property string|null $mailer
 * @property int $attempts
 * @property string|null $error
 * @property Carbon|null $sent_at
 * @property Carbon $created_at
 */
class EmailLog extends Model
{
    protected $guarded = [];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['sent_at' => 'datetime', 'attempts' => 'integer'];
    }

    /** Destinataire masqué pour l'affichage (a***@domaine.tld). */
    public function maskedRecipient(): string
    {
        [$local, $domain] = array_pad(explode('@', $this->recipient, 2), 2, '');

        return mb_substr($local, 0, 1).'***'.($domain !== '' ? '@'.$domain : '');
    }
}
