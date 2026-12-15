<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Api;

use App\Modules\Companies\Actions\Members\AssignMemberRoles;
use App\Modules\Companies\Support\AccessGuard;
use App\Modules\Companies\Support\WorkspaceQueries;
use App\Modules\Core\Http\Api\ApiResponse;
use App\Modules\Identity\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class UpdateMemberRoles
{
    public function __invoke(Request $request, int $member, WorkspaceQueries $queries, AssignMemberRoles $assign, AccessGuard $guard): JsonResponse
    {
        $data = $request->validate(['roles' => ['required', 'array', 'min:1', 'max:10'], 'roles.*' => ['integer']]);
        /** @var User $actor */
        $actor = $request->user();
        $m = $assign->handle($actor, $queries->membership($member), array_values(array_map(fn (mixed $id): int => (int) $id, $data['roles'])));

        return ApiResponse::data($queries->presentMember($m->load('user'), $guard));
    }
}
