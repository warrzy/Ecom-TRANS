<?php

declare(strict_types=1);

namespace App\Modules\Notifications;

use App\Modules\Core\Support\ModuleServiceProvider;
use App\Modules\Notifications\Listeners\RecordOutgoingMail;
use App\Modules\Notifications\Marketing\MailerLiteAudience;
use App\Modules\Notifications\Marketing\MarketingAudience;
use App\Modules\Notifications\Marketing\NullMarketingAudience;
use App\Modules\Notifications\Support\MailConfiguration;
use App\Modules\Notifications\Support\PlatformSettings;
use Illuminate\Mail\Events\MessageSending;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Event;

final class NotificationsServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(PlatformSettings::class);
        $this->app->singleton(MarketingAudience::class, fn (): MarketingAudience => filled(config('services.mailerlite.key'))
            ? new MailerLiteAudience((string) config('services.mailerlite.key'), (string) config('services.mailerlite.group'))
            : new NullMarketingAudience);
    }

    public function boot(): void
    {
        parent::boot();

        Event::listen(MessageSending::class, [RecordOutgoingMail::class, 'sending']);
        Event::listen(MessageSent::class, [RecordOutgoingMail::class, 'sent']);

        // Réglages SMTP saisis dans /super-admin et bac à sable : au démarrage,
        // puis avant chaque job (les workers Horizon voient les changements sans redémarrage).
        $this->app->make(MailConfiguration::class)->apply();
        Event::listen(JobProcessing::class, fn () => $this->app->make(MailConfiguration::class)->apply());
    }
}
