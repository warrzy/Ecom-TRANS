<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Marketing;

/** Aucune clé MailerLite : rien n'est envoyé, rien n'est simulé comme « envoyé ». */
final class NullMarketingAudience implements MarketingAudience
{
    public function isConfigured(): bool
    {
        return false;
    }

    public function subscribe(string $email, array $fields = []): bool
    {
        return false;
    }

    public function unsubscribe(string $email): bool
    {
        return false;
    }
}
