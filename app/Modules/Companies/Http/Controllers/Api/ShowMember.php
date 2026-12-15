<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Api;

use App\Modules\Companies\Support\AccessGuard;
use App\Modules\Companies\Support\WorkspaceQueries;
use App\Modules\Core\Http\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

final class ShowMember
{
    public function __invoke(int $member, WorkspaceQueries $queries, AccessGuard $guard): JsonResponse
    {
        $m = $queries->membership($member);

        return ApiResponse::data($queries->presentMember($m, $guard) + [
            'permissions' => $guard->permissionsOf($m->user, $m->company_id)->values()->all(),
        ]);
    }
}
