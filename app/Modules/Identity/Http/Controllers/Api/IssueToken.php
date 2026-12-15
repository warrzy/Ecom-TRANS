<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Api;

use App\Modules\Core\Http\Api\ApiResponse;
use App\Modules\Identity\Actions\Api\IssueApiToken;
use App\Modules\Identity\Http\Api\UserResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** POST /api/v1/auth/token — connexion d'une application (un jeton par appareil). */
final class IssueToken
{
    public function __invoke(Request $request, IssueApiToken $issue): JsonResponse
    {
        /** @var array{identifier: string, password: string, device_name: string, device_id?: string|null, platform?: string|null} $input */
        $input = $request->validate([
            'identifier' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
            'device_name' => ['required', 'string', 'max:100'],
            'device_id' => ['nullable', 'uuid'],
            'platform' => ['nullable', 'in:android,ios,web,windows,pwa'],
        ]);

        $result = $issue->attempt($request, $input);

        if (($result['two_factor_required'] ?? false) === true) {
            return ApiResponse::data(['two_factor_required' => true, 'challenge_token' => $result['challenge_token'] ?? null, 'expires_in' => IssueApiToken::CHALLENGE_TTL], 202);
        }

        return ApiResponse::data([
            'token' => $result['token'] ?? null,
            'token_type' => 'Bearer',
            'expires_at' => $result['expires_at'] ?? null,
            'user' => isset($result['user']) ? UserResource::make($result['user']) : null,
        ], 201);
    }
}
