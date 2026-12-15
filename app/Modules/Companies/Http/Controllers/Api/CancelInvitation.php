<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Api;

use App\Modules\Companies\Support\WorkspaceQueries;
use App\Modules\Core\Http\Api\ApiResponse;
use App\Modules\Identity\Actions\Invitations\RevokeInvitation;
use App\Modules\Identity\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class CancelInvitation
{
    public function __invoke(Request $request, int $invitation, WorkspaceQueries $queries, RevokeInvitation $revoke): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $i = $queries->invitation($invitation);
        $revoke->handle($i, $actor);

        return ApiResponse::data($queries->presentInvitation($i->refresh()));
    }
}
