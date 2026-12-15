<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Api;

use App\Modules\Core\Http\Api\ApiResponse;
use App\Modules\Identity\Actions\Profile\UpdateProfile;
use App\Modules\Identity\Http\Api\UserResource;
use App\Modules\Identity\Http\Requests\UpdateProfileRequest;
use App\Modules\Identity\Models\User;
use Illuminate\Http\JsonResponse;

final class UpdateMe
{
    public function __invoke(UpdateProfileRequest $request, UpdateProfile $update): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        return ApiResponse::data(UserResource::make($update->handle($user, $request->validated())));
    }
}
