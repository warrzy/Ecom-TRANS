<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Workspace;

use App\Modules\Companies\Models\Role;
use App\Modules\Companies\Support\AccessGuard;
use App\Modules\Companies\Support\WorkspaceQueries;
use App\Modules\Identity\Contracts\OtpChannel;
use App\Modules\Identity\Enums\CompanyRole;
use App\Modules\Identity\Enums\MembershipStatus;
use App\Modules\Identity\Models\CompanyMembership;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Liste des collaborateurs : recherche multicritère, filtres rôle et statut, pagination serveur. */
final class MembersIndex
{
    public function __invoke(Request $request, WorkspaceQueries $queries, AccessGuard $guard, OtpChannel $sms): Response
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'role' => ['nullable', 'string', 'max:60'],
            'status' => ['nullable', 'in:active,suspended,revoked'],
        ]);

        $page = $queries->members($filters)->paginate(15)->withQueryString();

        return Inertia::render('workspace/members/Index', [
            'filters' => ['q' => $filters['q'] ?? '', 'role' => $filters['role'] ?? '', 'status' => $filters['status'] ?? ''],
            'members' => [
                'data' => collect($page->items())->map(fn (CompanyMembership $m) => $queries->presentMember($m, $guard))->values(),
                'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'total' => $page->total(), 'per_page' => $page->perPage()],
                'links' => ['prev' => $page->previousPageUrl(), 'next' => $page->nextPageUrl()],
            ],
            'roles' => $queries->roles()->map(fn (Role $r) => ['value' => (string) $r->id, 'label' => $r->displayLabel(), 'system' => $r->company_id === null])->values(),
            'statuses' => collect(MembershipStatus::cases())->map(fn (MembershipStatus $s) => ['value' => $s->value, 'label' => $s->label()])->values(),
            'smsAvailable' => $sms->isAvailable(),
            'invitable' => collect(CompanyRole::invitable())->map(fn (CompanyRole $r) => ['value' => $r->value, 'label' => $r->label()])->values(),
        ]);
    }
}
