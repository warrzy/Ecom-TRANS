<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Api;

use App\Modules\Companies\Actions\Roles\DeleteCustomRole;
use App\Modules\Companies\Support\WorkspaceQueries;
use App\Modules\Core\Http\Api\ApiResponse;
use App\Modules\Identity\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class DeleteRole
{
    public function __invoke(Request $request, int $role, WorkspaceQueries $queries, DeleteCustomRole $delete): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $delete->handle($actor, $queries->companyId(), $queries->role($role));

        return ApiResponse::message('Rôle supprimé.');
    }
}
