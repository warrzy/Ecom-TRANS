<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Api;

use App\Modules\Core\Http\Api\ApiResponse;
use App\Modules\Identity\Actions\Auth\RequestPasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** POST /api/v1/auth/password/forgot — réponse neutre (aucune énumération des comptes). */
final class ForgotPassword
{
    public function __invoke(Request $request, RequestPasswordReset $reset): JsonResponse
    {
        $request->validate(['identifier' => ['required', 'string', 'max:255']]);
        $channel = $reset->handle((string) $request->input('identifier'));

        return ApiResponse::data(['message' => RequestPasswordReset::NEUTRAL_MESSAGE, 'next' => $channel === 'phone' ? 'code' : 'email']);
    }
}
