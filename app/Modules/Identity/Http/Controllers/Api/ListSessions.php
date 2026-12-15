<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Api;

use App\Modules\Core\Http\Api\ApiResponse;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Models\UserSession;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** GET /api/v1/me/sessions — sessions web (navigateurs) du compte. */
final class ListSessions
{
    public function __invoke(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return ApiResponse::data($user->deviceSessions()->active()->latest('last_activity_at')->get()->map(fn (UserSession $s): array => [
            'id' => $s->id,
            'browser' => $s->browser,
            'platform' => $s->platform,
            'ip_address' => $s->ip_address,
            'last_activity_at' => $s->last_activity_at->toIso8601String(),
        ])->values()->all());
    }
}
