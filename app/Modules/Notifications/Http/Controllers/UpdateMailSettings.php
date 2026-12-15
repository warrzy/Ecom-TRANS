<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Controllers;

use App\Modules\Audit\Support\AuditLogger;
use App\Modules\Identity\Models\User;
use App\Modules\Notifications\Support\MailConfiguration;
use App\Modules\Notifications\Support\PlatformSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Enregistre la configuration SMTP (chiffrée). Mot de passe vide = inchangé.
 * « reset » supprime les réglages : retour aux variables d'environnement.
 */
final class UpdateMailSettings
{
    public function __invoke(Request $request, PlatformSettings $settings, MailConfiguration $mail, AuditLogger $audit): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        if ($request->boolean('reset')) {
            $settings->put(array_fill_keys(['mail.smtp.host', 'mail.smtp.port', 'mail.smtp.scheme', 'mail.smtp.username', 'mail.smtp.password', 'mail.from.address', 'mail.from.name'], null), $actor->id);
            $audit->record('platform.mail_settings_reset', $actor, null, [], false);
            // Les variables d'environnement reprennent effet au prochain démarrage du processus.

            return back()->with('success', 'Configuration e-mail rétablie depuis les variables d’environnement.');
        }

        $data = $request->validate([
            'host' => ['required', 'string', 'max:190'],
            'port' => ['required', 'integer', 'in:25,465,587,2525'],
            'scheme' => ['required', 'in:smtp,smtps'],
            'username' => ['required', 'string', 'max:190'],
            'password' => ['nullable', 'string', 'max:255'],
            'from_address' => ['required', 'email:rfc', 'max:190'],
            'from_name' => ['required', 'string', 'max:80'],
        ], ['port.in' => 'Port SMTP attendu : 465 (SSL), 587 (STARTTLS), 25 ou 2525.']);

        $values = [
            'mail.smtp.host' => $data['host'],
            'mail.smtp.port' => (int) $data['port'],
            'mail.smtp.scheme' => $data['scheme'],
            'mail.smtp.username' => $data['username'],
            'mail.from.address' => $data['from_address'],
            'mail.from.name' => $data['from_name'],
        ];
        if (! empty($data['password'])) {
            $values['mail.smtp.password'] = $data['password'];
        }
        $settings->put($values, $actor->id);
        $mail->apply();

        // Jamais le mot de passe dans le journal.
        $audit->record('platform.mail_settings_updated', $actor, null, ['host' => $data['host'], 'port' => (int) $data['port'], 'scheme' => $data['scheme'], 'password_changed' => ! empty($data['password'])], false);

        return back()->with('success', 'Configuration e-mail enregistrée. Envoyez un e-mail de test pour valider la connexion.');
    }
}
