<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Api;

use App\Modules\Core\Http\Api\ApiResponse;
use App\Modules\Identity\Models\ApiToken;
use App\Modules\Identity\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** GET /api/v1/me/devices — appareils connectés par jeton (jamais le jeton lui-même). */
final class ListDevices
{
    public function __invoke(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $current = $user->currentAccessToken();
        $currentId = $current instanceof ApiToken ? $current->id : null;

        $tokens = ApiToken::query()->where('tokenable_type', $user->getMorphClass())->where('tokenable_id', $user->id)->latest('id')->get();

        return ApiResponse::data($tokens->map(fn (ApiToken $t): array => [
            'id' => $t->id,
            'name' => $t->name,
            'device_id' => $t->device_id,
            'platform' => $t->platform,
            'ip_address' => $t->ip_address,
            'last_used_at' => $t->last_used_at?->toIso8601String(),
            'expires_at' => $t->expires_at?->toIso8601String(),
            'created_at' => $t->created_at->toIso8601String(),
            'current' => $t->id === $currentId,
        ])->values()->all());
    }
}
