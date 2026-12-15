<?php

declare(strict_types=1);

namespace App\Modules\Tenancy;

use App\Modules\Core\Support\ModuleServiceProvider;
use App\Modules\Tenancy\Support\TenantContext;

final class TenancyServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        // Scoped: reset for every request / queued job (Octane & Horizon safe).
        $this->app->scoped(TenantContext::class);
    }
}
