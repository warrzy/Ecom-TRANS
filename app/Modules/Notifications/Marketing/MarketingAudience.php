<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Marketing;

/**
 * Audience marketing (lettres d'information, campagnes). Strictement séparée
 * des e-mails transactionnels : seuls les comptes ayant consenti y figurent.
 */
interface MarketingAudience
{
    public function isConfigured(): bool;

    /**
     * @param  array<string, string|null>  $fields
     */
    public function subscribe(string $email, array $fields = []): bool;

    public function unsubscribe(string $email): bool;
}
