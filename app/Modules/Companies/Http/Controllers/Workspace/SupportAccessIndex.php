<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Workspace;

use App\Modules\Companies\Actions\Support\GrantSupportAccess;
use App\Modules\Companies\Support\AccessGuard;
use App\Modules\Companies\Support\WorkspaceQueries;
use App\Modules\Identity\Models\CompanyMembership;
use Inertia\Inertia;
use Inertia\Response;

final class SupportAccessIndex
{
    public function __invoke(WorkspaceQueries $queries, AccessGuard $guard): Response
    {
        $grants = $queries->members(['kind' => CompanyMembership::KIND_SUPPORT])->limit(50)->get();

        return Inertia::render('workspace/support/Index', [
            'grants' => $grants->map(fn (CompanyMembership $m) => [
                ...$queries->presentMember($m, $guard),
                'usable' => $m->status === 'active' && $m->expires_at?->isFuture(),
            ])->values(),
            'maxHours' => GrantSupportAccess::MAX_HOURS,
        ]);
    }
}
