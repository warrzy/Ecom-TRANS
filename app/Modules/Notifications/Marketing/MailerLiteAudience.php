<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Marketing;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Client minimal de l'API MailerLite (connect.mailerlite.com). La clé n'est
 * jamais journalisée ; une erreur réseau ne bloque jamais l'action métier.
 */
final class MailerLiteAudience implements MarketingAudience
{
    public function __construct(#[\SensitiveParameter] private readonly string $key, private readonly string $group = '') {}

    public function isConfigured(): bool
    {
        return $this->key !== '';
    }

    public function subscribe(string $email, array $fields = []): bool
    {
        $payload = ['email' => $email, 'fields' => array_filter($fields, fn ($v) => $v !== null && $v !== '')];
        if ($this->group !== '') {
            $payload['groups'] = [$this->group];
        }

        return $this->send(fn (PendingRequest $http) => $http->post('/subscribers', $payload));
    }

    public function unsubscribe(string $email): bool
    {
        return $this->send(fn (PendingRequest $http) => $http->put('/subscribers/'.rawurlencode($email), ['status' => 'unsubscribed']));
    }

    /**
     * @param  callable(PendingRequest): Response  $call
     */
    private function send(callable $call): bool
    {
        try {
            $response = $call(Http::baseUrl((string) config('services.mailerlite.endpoint'))->withToken($this->key)->acceptJson()->timeout(10)->retry(2, 500, throw: false));

            return $response->successful();
        } catch (Throwable $e) {
            Log::warning('MailerLite indisponible', ['error' => $e::class]);

            return false;
        }
    }
}
