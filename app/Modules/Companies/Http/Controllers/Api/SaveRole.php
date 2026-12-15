<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Api;

use App\Modules\Companies\Actions\Roles\SaveCustomRole;
use App\Modules\Companies\Models\Company;
use App\Modules\Companies\Support\WorkspaceQueries;
use App\Modules\Core\Http\Api\ApiResponse;
use App\Modules\Identity\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** POST /company/roles (création) et PUT /company/roles/{id} (modification). */
final class SaveRole
{
    public function __invoke(Request $request, WorkspaceQueries $queries, SaveCustomRole $save, ?int $role = null): JsonResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:60'],
            'description' => ['nullable', 'string', 'max:255'],
            'permissions' => ['required', 'array', 'min:1'],
            'permissions.*' => ['string', 'max:60'],
        ]);
        /** @var User $actor */
        $actor = $request->user();
        $existing = $role !== null ? $queries->role($role) : null;
        $saved = $save->handle($actor, Company::query()->findOrFail($queries->companyId()), $data['label'], array_values($data['permissions']), $data['description'] ?? null, $existing);

        return ApiResponse::data(WorkspaceQueries::presentRole($saved), $existing === null ? 201 : 200);
    }
}
