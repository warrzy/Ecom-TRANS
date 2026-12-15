<?php

declare(strict_types=1);

namespace App\Modules\Core\Support;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;
use ReflectionClass;

/**
 * Base provider for every module under app/Modules.
 *
 * Conventions (all optional) relative to the module root:
 *  - Routes/web.php          loaded with the "web" middleware group
 *  - Routes/api.php          loaded under /api/v1 with the "api" middleware group
 *  - Database/Migrations     registered as a migration path
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    public const API_PREFIX = 'api/v1';

    public function boot(): void
    {
        $this->bootModule();
    }

    protected function bootModule(): void
    {
        $root = $this->modulePath();

        if (is_dir($root.'/Database/Migrations')) {
            $this->loadMigrationsFrom($root.'/Database/Migrations');
        }

        if ($this->app->routesAreCached()) {
            return;
        }

        if (is_file($root.'/Routes/web.php')) {
            Route::middleware('web')->group($root.'/Routes/web.php');
        }

        if (is_file($root.'/Routes/api.php')) {
            Route::middleware('api')
                ->prefix(self::API_PREFIX)
                ->as('api.v1.')
                ->group($root.'/Routes/api.php');
        }
    }

    protected function modulePath(): string
    {
        return dirname((string) (new ReflectionClass(static::class))->getFileName());
    }
}
