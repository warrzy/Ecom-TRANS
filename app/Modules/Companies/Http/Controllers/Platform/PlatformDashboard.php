<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Platform;

use App\Modules\Audit\Models\AuditLog;
use App\Modules\Companies\Models\Company;
use App\Modules\Companies\Support\AuditPresenter;
use App\Modules\Identity\Enums\ApplicationStatus;
use App\Modules\Identity\Enums\PlatformRole;
use App\Modules\Identity\Models\CompanyApplication;
use App\Modules\Identity\Models\User;
use App\Modules\Tenancy\Support\TenantContext;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Tableau de bord de l'administration centrale : indicateurs de plateforme
 * uniquement (comptages), jamais de données métier des compagnies.
 */
final class PlatformDashboard
{
    public function __invoke(Request $request, TenantContext $tenant): Response
    {
        /** @var User $user */
        $user = $request->user();
        $role = $user->platformRole();

        return Inertia::render('platform/Dashboard', [
            'role' => $role?->label(),
            'stats' => $user->can('platform.companies.view') ? [
                'companies' => Company::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
                'pending_applications' => CompanyApplication::query()->where('status', ApplicationStatus::Pending)->count(),
                'users' => User::query()->count(),
            ] : null,
            'activity' => $user->can('platform.audit.view')
                ? $tenant->runAsLandlord(fn () => AuditLog::query()->with('actor')->whereNull('company_id')->latest('id')->limit(10)->get())
                    ->map(fn (AuditLog $l) => AuditPresenter::present($l))->values()
                : null,
            'permissions' => collect($role?->permissions() ?? [])->map(fn (string $p) => PlatformRole::catalog()[$p] ?? $p)->values(),
        ]);
    }
}
