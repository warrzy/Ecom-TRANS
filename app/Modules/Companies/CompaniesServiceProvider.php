<?php

declare(strict_types=1);

namespace App\Modules\Companies;

use App\Modules\Companies\Console\ExpireSupportAccessCommand;
use App\Modules\Companies\Console\PermissionsMatrixCommand;
use App\Modules\Companies\Console\SyncAccessCatalogCommand;
use App\Modules\Companies\Support\AccessGuard;
use App\Modules\Companies\Support\ActiveCompany;
use App\Modules\Core\Support\ModuleServiceProvider;
use App\Modules\Identity\Models\User;
use Illuminate\Support\Facades\Gate;

final class CompaniesServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        // Compagnie active : propre à chaque requête / job.
        $this->app->scoped(ActiveCompany::class);
        $this->app->singleton(AccessGuard::class);
    }

    public function boot(): void
    {
        parent::boot();

        if ($this->app->runningInConsole()) {
            $this->commands([SyncAccessCatalogCommand::class, ExpireSupportAccessCommand::class, PermissionsMatrixCommand::class]);
        }

        // Permissions de plateforme (« platform.* ») : portées par le rôle de plateforme,
        // jamais par un rôle de compagnie. Elles ne donnent accès à aucune donnée métier.
        Gate::before(function (mixed $user, string $ability): ?bool {
            if (! str_starts_with($ability, 'platform.')) {
                return null;
            }

            return $user instanceof User && $user->hasPlatformPermission($ability);
        });
    }
}
