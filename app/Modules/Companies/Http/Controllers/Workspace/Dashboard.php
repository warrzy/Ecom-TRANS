<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Workspace;

use App\Modules\Audit\Models\AuditLog;
use App\Modules\Companies\Support\ActiveCompany;
use App\Modules\Companies\Support\AuditPresenter;
use App\Modules\Companies\Support\WorkspaceQueries;
use App\Modules\Identity\Models\CompanyInvitation;
use App\Modules\Identity\Models\CompanyMembership;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Tableau de bord de l'espace compagnie (/app) : données réelles de la compagnie active. */
final class Dashboard
{
    public function __invoke(Request $request, ActiveCompany $active, WorkspaceQueries $queries): Response
    {
        $companyId = $queries->companyId();
        $membership = $active->current();
        $can = fn (string $p): bool => (bool) $request->user()?->can($p);

        $counts = CompanyMembership::query()->where('company_id', $companyId)->where('kind', CompanyMembership::KIND_MEMBER)
            ->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return Inertia::render('workspace/Dashboard', [
            'company' => [
                'name' => $membership?->company->name,
                'country' => $membership?->company->country_code->label(),
                'role' => $membership?->role->label(),
                'support' => $membership?->isSupport() ?? false,
                'support_expires_at' => $membership?->expires_at?->toIso8601String(),
            ],
            'stats' => $can('members.view') ? [
                'active' => (int) ($counts['active'] ?? 0),
                'suspended' => (int) ($counts['suspended'] ?? 0),
                'pending_invitations' => CompanyInvitation::query()->where('company_id', $companyId)
                    ->whereNull('accepted_at')->whereNull('revoked_at')->where('expires_at', '>', now())->count(),
                'custom_roles' => $queries->roles()->whereNotNull('company_id')->count(),
                'support_active' => CompanyMembership::query()->usable()->where('company_id', $companyId)->where('kind', CompanyMembership::KIND_SUPPORT)->count(),
            ] : null,
            'activity' => $can('audit.view')
                ? AuditLog::query()->with('actor')->latest('id')->limit(8)->get()->map(fn (AuditLog $l) => AuditPresenter::present($l))->values()
                : null,
        ]);
    }
}
