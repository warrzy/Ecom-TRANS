<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Controllers;

use App\Modules\Audit\Support\AuditLogger;
use App\Modules\Identity\Models\User;
use App\Modules\Notifications\Mail\TestMailNotification;
use App\Modules\Notifications\Support\MailConfiguration;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Throwable;

/** Envoie un e-mail de test à l'administrateur connecté et rapporte le résultat réel. */
final class SendTestMail
{
    public function __invoke(Request $request, MailConfiguration $config, AuditLogger $audit): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        if ($actor->email === null) {
            return back()->with('error', 'Votre compte n’a pas d’adresse e-mail.');
        }

        $host = (string) ($config->describe()['host'] ?? 'serveur inconnu');

        try {
            Notification::route('mail', $actor->email)->notifyNow(new TestMailNotification($host));
        } catch (Throwable $e) {
            $audit->record('platform.mail_test_failed', $actor, null, ['host' => $host, 'error' => mb_substr($e->getMessage(), 0, 200)], false);

            return back()->with('error', 'Échec de l’envoi : '.mb_substr($e->getMessage(), 0, 200));
        }

        $audit->record('platform.mail_test_sent', $actor, null, ['host' => $host, 'mailer' => config('mail.default')], false);

        return back()->with('success', "E-mail de test envoyé à {$actor->email} via {$host} (pilote « ".config('mail.default').' »).');
    }
}
