<?php

declare(strict_types=1);

namespace App\Modules\Tenancy;

use App\Modules\Core\Support\ModuleServiceProvider;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Queue\Events\JobExceptionOccurred;
use Illuminate\Queue\Events\JobProcessed;
use Illuminate\Queue\Events\JobProcessing;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Queue;
use Spatie\Permission\PermissionRegistrar;

final class TenancyServiceProvider extends ModuleServiceProvider
{
    public const PAYLOAD_KEY = 'tenant_company_id';

    public function register(): void
    {
        // Scoped: reset for every request / queued job (Octane & Horizon safe).
        $this->app->scoped(TenantContext::class);
    }

    public function boot(): void
    {
        parent::boot();

        // Isolation des files : chaque job (y compris notifications, exports,
        // e-mails mis en file) emporte la compagnie active au moment de sa
        // création et s'exécute dans ce seul contexte.
        Queue::createPayloadUsing(fn (): array => [self::PAYLOAD_KEY => $this->app->make(TenantContext::class)->id()]);

        // Pile : avec la file « sync », le job s'exécute au milieu de la requête ;
        // le contexte de la requête est restauré à la fin du job.
        $stack = [];
        $apply = function (?int $companyId): void {
            $context = $this->app->make(TenantContext::class);
            $companyId !== null ? $context->set($companyId) : $context->forget();
            $this->app->make(PermissionRegistrar::class)->setPermissionsTeamId($companyId);
        };

        Event::listen(JobProcessing::class, function (JobProcessing $event) use (&$stack, $apply): void {
            $stack[] = $this->app->make(TenantContext::class)->id();
            $companyId = $event->job->payload()[self::PAYLOAD_KEY] ?? null;
            $apply(is_int($companyId) ? $companyId : null);
        });

        $restore = function () use (&$stack, $apply): void {
            $apply($stack === [] ? null : array_pop($stack));
        };
        Event::listen(JobProcessed::class, $restore);
        Event::listen(JobExceptionOccurred::class, $restore);
    }
}
