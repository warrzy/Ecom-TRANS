<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Api;

use App\Modules\Companies\Support\AccessGuard;
use App\Modules\Companies\Support\WorkspaceQueries;
use App\Modules\Core\Http\Api\ApiResponse;
use App\Modules\Identity\Models\CompanyMembership;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** GET /api/v1/company/members — recherche, filtres, tri, pagination. */
final class ListMembers
{
    public function __invoke(Request $request, WorkspaceQueries $queries, AccessGuard $guard): JsonResponse
    {
        /** @var array{q?: string|null, role?: string|null, status?: string|null, sort?: string|null, per_page?: int|string|null} $filters */
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'role' => ['nullable', 'string', 'max:60'],
            'status' => ['nullable', 'in:active,suspended,revoked'],
            'sort' => ['nullable', 'in:name,-name,joined_at,-joined_at,last_active_at,-last_active_at'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $page = $queries->members($filters)->paginate((int) ($filters['per_page'] ?? 25))->withQueryString();

        return ApiResponse::paginated($page, fn (CompanyMembership $m): array => $queries->presentMember($m, $guard));
    }
}
