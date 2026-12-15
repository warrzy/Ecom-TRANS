<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Support;

use Illuminate\Contracts\Config\Repository;
use Illuminate\Support\Facades\Mail;

/**
 * Configuration du serveur SMTP transactionnel (Hostinger par défaut).
 *
 * Priorité : réglages saisis dans /super-admin (chiffrés en base) > variables
 * d'environnement. Le fournisseur reste interchangeable : seuls hôte, port,
 * chiffrement et identifiants changent. Le mot de passe n'est jamais relu
 * vers l'interface.
 */
final class MailConfiguration
{
    public const KEYS = ['mail.smtp.host', 'mail.smtp.port', 'mail.smtp.scheme', 'mail.smtp.username', 'mail.smtp.password', 'mail.from.address', 'mail.from.name'];

    public function __construct(private readonly PlatformSettings $settings, private readonly Repository $config) {}

    public function apply(): void
    {
        $overrides = array_filter(array_intersect_key($this->settings->all(), array_flip(self::KEYS)), fn ($v) => $v !== null && $v !== '');
        $changed = false;
        if ($overrides !== []) {
            $changed = $this->config->get('mail.default') !== 'smtp';
            $this->config->set('mail.default', 'smtp');
            foreach ($overrides as $key => $value) {
                $path = str_replace('mail.smtp.', 'mail.mailers.smtp.', $key);
                $changed = $changed || $this->config->get($path) !== $value;
                $this->config->set($path, $value);
            }
        }
        // Processus longs (Horizon) : le transport SMTP est recréé si la configuration a changé.
        if ($changed && app()->resolved('mail.manager')) {
            app('mail.manager')->purge('smtp');
        }

        // Bac à sable : tous les e-mails partent vers une seule adresse de test.
        $sandbox = (string) $this->config->get('mail.sandbox.to', '');
        if ((bool) $this->config->get('mail.sandbox.enabled') && $sandbox !== '') {
            Mail::alwaysTo($sandbox);
        }
    }

    /**
     * Vue de la configuration pour l'interface : aucun secret.
     *
     * @return array<string, mixed>
     */
    public function describe(): array
    {
        $smtp = (array) $this->config->get('mail.mailers.smtp', []);
        $stored = $this->settings->all();

        return [
            'mailer' => (string) $this->config->get('mail.default'),
            'host' => $smtp['host'] ?? null,
            'port' => isset($smtp['port']) ? (int) $smtp['port'] : null,
            'scheme' => $smtp['scheme'] ?? null,
            'username' => $smtp['username'] ?? null,
            'passwordSet' => ! empty($smtp['password']),
            'fromAddress' => $this->config->get('mail.from.address'),
            'fromName' => $this->config->get('mail.from.name'),
            'source' => array_intersect_key($stored, array_flip(self::KEYS)) !== [] ? 'platform' : 'environment',
            'sandbox' => (bool) $this->config->get('mail.sandbox.enabled') ? (string) $this->config->get('mail.sandbox.to') : null,
            'isHostinger' => str_ends_with((string) ($smtp['host'] ?? ''), 'hostinger.com'),
        ];
    }
}
