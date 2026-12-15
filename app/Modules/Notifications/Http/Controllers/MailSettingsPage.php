<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Http\Controllers;

use App\Modules\Notifications\Marketing\MarketingAudience;
use App\Modules\Notifications\Models\EmailLog;
use App\Modules\Notifications\Support\MailConfiguration;
use Inertia\Inertia;
use Inertia\Response;

/** /super-admin/e-mails : configuration SMTP (sans secret), journal, état MailerLite. */
final class MailSettingsPage
{
    public function __invoke(MailConfiguration $config, MarketingAudience $marketing): Response
    {
        return Inertia::render('platform/Mail', [
            'config' => $config->describe(),
            'marketing' => ['configured' => $marketing->isConfigured()],
            'logs' => EmailLog::query()->latest('id')->limit(50)->get()->map(fn (EmailLog $l): array => [
                'id' => $l->uuid,
                'template' => $l->template,
                'recipient' => $l->maskedRecipient(),
                'subject' => $l->subject,
                'status' => $l->status,
                'error' => $l->error,
                'company_id' => $l->company_id,
                'created_at' => $l->created_at->toIso8601String(),
            ])->values(),
            'stats' => EmailLog::query()->where('created_at', '>=', now()->subDay())->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }
}
