<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Api;

use App\Modules\Companies\Support\AccessGuard;
use App\Modules\Companies\Support\ActiveCompany;
use App\Modules\Core\Http\Api\ApiResponse;
use App\Modules\Identity\Models\CompanyMembership;
use App\Modules\Identity\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** GET /api/v1/company — compagnie active et permissions effectives (menus, écrans hors ligne). */
final class CompanyContext
{
    public function __invoke(Request $request, ActiveCompany $active, AccessGuard $guard): JsonResponse
    {
        /** @var CompanyMembership $membership */
        $membership = $active->current();

        return ApiResponse::data(self::present($membership, $guard));
    }

    /**
     * @return array<string, mixed>
     */
    public static function present(CompanyMembership $m, AccessGuard $guard): array
    {
        /** @var User $user */
        $user = $m->user;

        return [
            'company' => [
                'id' => $m->company->uuid,
                'name' => $m->company->name,
                'country_code' => $m->company->country_code->value,
                'currency' => $m->company->currency,
                'timezone' => $m->company->timezone,
            ],
            'function' => $m->role->value,
            'function_label' => $m->role->label(),
            'support' => $m->isSupport(),
            'expires_at' => $m->expires_at?->toIso8601String(),
            'permissions' => $guard->permissionsOf($user, $m->company_id)->values()->all(),
        ];
    }
}
