<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Api;

use App\Modules\Core\Http\Api\ApiResponse;
use App\Modules\Identity\Actions\Api\IssueApiToken;
use App\Modules\Identity\Http\Api\UserResource;
use App\Modules\Identity\Support\TwoFactorAuthenticator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** POST /api/v1/auth/two-factor — second facteur, puis délivrance du jeton. */
final class CompleteTwoFactor
{
    public function __invoke(Request $request, IssueApiToken $issue, TwoFactorAuthenticator $twoFactor): JsonResponse
    {
        /** @var array{challenge_token: string, code?: string|null, recovery_code?: string|null} $input */
        $input = $request->validate([
            'challenge_token' => ['required', 'string', 'max:4096'],
            'code' => ['nullable', 'required_without:recovery_code', 'digits:6'],
            'recovery_code' => ['nullable', 'string', 'max:40'],
        ]);

        $result = $issue->completeChallenge($request, $input, $twoFactor);

        return ApiResponse::data(['token' => $result['token'], 'token_type' => 'Bearer', 'expires_at' => $result['expires_at'], 'user' => UserResource::make($result['user'])], 201);
    }
}
