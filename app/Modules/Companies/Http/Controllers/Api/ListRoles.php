<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Api;

use App\Modules\Companies\Models\Role;
use App\Modules\Companies\Support\WorkspaceQueries;
use App\Modules\Core\Http\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

final class ListRoles
{
    public function __invoke(WorkspaceQueries $queries): JsonResponse
    {
        $counts = $queries->roleCounts();

        return ApiResponse::data($queries->roles()->map(fn (Role $r): array => WorkspaceQueries::presentRole($r, $counts[$r->id] ?? 0))->values()->all());
    }
}
