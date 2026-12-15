<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Api;

use App\Modules\Companies\Support\WorkspaceQueries;
use App\Modules\Core\Http\Api\ApiResponse;
use App\Modules\Identity\Models\CompanyInvitation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ListInvitations
{
    public function __invoke(Request $request, WorkspaceQueries $queries): JsonResponse
    {
        $request->validate(['per_page' => ['nullable', 'integer', 'min:1', 'max:100']]);
        $page = CompanyInvitation::query()->where('company_id', $queries->companyId())->latest('id')->paginate((int) $request->integer('per_page', 25));

        return ApiResponse::paginated($page, fn (CompanyInvitation $i): array => $queries->presentInvitation($i));
    }
}
