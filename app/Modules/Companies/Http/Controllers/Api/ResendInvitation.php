<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Api;

use App\Modules\Companies\Support\WorkspaceQueries;
use App\Modules\Core\Http\Api\ApiResponse;
use App\Modules\Identity\Actions\Invitations\ResendInvitation as ResendInvitationAction;
use App\Modules\Identity\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class ResendInvitation
{
    public function __invoke(Request $request, int $invitation, WorkspaceQueries $queries, ResendInvitationAction $resend): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $result = $resend->handle($queries->invitation($invitation), $actor);

        return ApiResponse::data($queries->presentInvitation($result['invitation']) + ['channel' => $result['channel']]);
    }
}
