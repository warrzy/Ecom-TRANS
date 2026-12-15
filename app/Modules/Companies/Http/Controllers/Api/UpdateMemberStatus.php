<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Api;

use App\Modules\Companies\Actions\Members\ChangeMembershipStatus;
use App\Modules\Companies\Support\AccessGuard;
use App\Modules\Companies\Support\WorkspaceQueries;
use App\Modules\Core\Http\Api\ApiResponse;
use App\Modules\Identity\Enums\MembershipStatus;
use App\Modules\Identity\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class UpdateMemberStatus
{
    public function __invoke(Request $request, int $member, WorkspaceQueries $queries, ChangeMembershipStatus $change, AccessGuard $guard): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:active,suspended,revoked'],
            'reason' => ['nullable', 'string', 'max:255', 'required_if:status,revoked'],
        ]);
        /** @var User $actor */
        $actor = $request->user();
        $m = $change->handle($actor, $queries->membership($member), MembershipStatus::from($data['status']), $data['reason'] ?? null);

        return ApiResponse::data($queries->presentMember($m->load('user'), $guard));
    }
}
