<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Api;

use App\Modules\Core\Http\Api\ApiResponse;
use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Models\ApiToken;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\SecurityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** POST /api/v1/auth/logout — révoque le jeton utilisé. */
final class RevokeToken
{
    public function __invoke(Request $request, SecurityLog $log): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $token = $user->currentAccessToken();
        if ($token instanceof ApiToken) {
            $token->delete();
        }
        $log->record(SecurityEventType::Logout, $user, ['channel' => 'api']);

        return ApiResponse::message('Déconnecté.');
    }
}
