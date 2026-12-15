<?php

declare(strict_types=1);

namespace App\Modules\Identity\Http\Controllers\Api;

use App\Modules\Core\Http\Api\ApiResponse;
use App\Modules\Identity\Actions\Registration\RegisterTraveler;
use App\Modules\Identity\Http\Api\UserResource;
use App\Modules\Identity\Http\Requests\RegisterTravelerRequest;
use Illuminate\Http\JsonResponse;

/** POST /api/v1/auth/register — compte voyageur (l'application se connecte ensuite via /auth/token). */
final class Register
{
    public function __invoke(RegisterTravelerRequest $request, RegisterTraveler $register): JsonResponse
    {
        /** @var array{first_name: string, last_name: string, email?: string|null, phone?: string|null, password: string, country_code: string} $data */
        $data = $request->safe()->only(['first_name', 'last_name', 'email', 'phone', 'password', 'country_code']);

        return ApiResponse::data(['user' => UserResource::make($register->handle($data))], 201);
    }
}
