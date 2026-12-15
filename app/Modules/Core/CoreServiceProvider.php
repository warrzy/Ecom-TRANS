<?php

declare(strict_types=1);

namespace App\Modules\Core;

use App\Modules\Core\Support\ModuleRegistry;
use App\Modules\Core\Support\ModuleServiceProvider;
use Illuminate\Database\Eloquent\Model;

final class CoreServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ModuleRegistry::class, fn (): ModuleRegistry => new ModuleRegistry(app_path('Modules')));

        foreach ($this->app->make(ModuleRegistry::class)->providers() as $provider) {
            $this->app->register($provider);
        }
    }

    public function boot(): void
    {
        parent::boot();

        // Fail fast on lazy loading, silently discarded attributes and
        // missing attributes everywhere except production.
        Model::shouldBeStrict(! $this->app->isProduction());
    }
}
