<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Api;

use App\Modules\Companies\Models\Company;
use App\Modules\Companies\Support\AccessGuard;
use App\Modules\Companies\Support\ActiveCompany;
use App\Modules\Core\Http\Api\ApiResponse;
use App\Modules\Identity\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * POST /api/v1/companies/{id}/activate — mémorise la compagnie par défaut du
 * compte et renvoie les permissions. Les clients envoient ensuite X-Company.
 */
final class ActivateCompany
{
    public function __invoke(Request $request, Company $company, ActiveCompany $active, AccessGuard $guard): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $membership = $active->switch($user, $company, null);

        return ApiResponse::data(CompanyContext::present($membership, $guard));
    }
}
