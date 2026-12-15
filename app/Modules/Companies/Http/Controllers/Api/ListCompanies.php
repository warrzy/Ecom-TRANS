<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Api;

use App\Modules\Core\Http\Api\ApiResponse;
use App\Modules\Identity\Models\CompanyMembership;
use App\Modules\Identity\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** GET /api/v1/companies — compagnies du compte (y compris inutilisables, avec la raison). */
final class ListCompanies
{
    public function __invoke(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        $memberships = CompanyMembership::query()->with('company')->where('user_id', $user->id)->where('status', '!=', 'revoked')
            ->orderByDesc('last_active_at')->orderBy('id')->get();

        return ApiResponse::data($memberships->map(fn (CompanyMembership $m): array => [
            'id' => $m->company->uuid,
            'name' => $m->company->name,
            'country_code' => $m->company->country_code->value,
            'currency' => $m->company->currency,
            'timezone' => $m->company->timezone,
            'function' => $m->role->value,
            'function_label' => $m->role->label(),
            'kind' => $m->kind,
            'status' => $m->status,
            'usable' => $m->isUsable(),
            'expires_at' => $m->expires_at?->toIso8601String(),
            'remembered' => $user->current_company_id === $m->company_id,
        ])->values()->all());
    }
}
