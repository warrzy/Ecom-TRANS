<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Api;

use App\Modules\Core\Http\Api\ApiResponse;
use App\Modules\Identity\Enums\SecurityEventType;
use App\Modules\Identity\Models\User;
use App\Modules\Identity\Support\SecurityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** DELETE /api/v1/me/devices/{id} — déconnecte un appareil (perte, vol, remplacement). */
final class RevokeDevice
{
    public function __invoke(Request $request, int $device, SecurityLog $log): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $token = $user->tokens()->whereKey($device)->firstOrFail();
        $token->delete();
        $log->record(SecurityEventType::SessionRevoked, $user, ['channel' => 'api', 'device' => $token->name]);

        return ApiResponse::message('Appareil déconnecté.');
    }
}
