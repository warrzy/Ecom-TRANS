<?php

declare(strict_types=1);

namespace App\Modules\Companies\Http\Controllers\Api;

use App\Modules\Companies\Access\PermissionCatalog;
use App\Modules\Core\Http\Api\ApiResponse;
use Illuminate\Http\JsonResponse;

/** GET /api/v1/permissions — catalogue des permissions (libellés français, disponibilité). */
final class PermissionCatalogController
{
    public function __invoke(): JsonResponse
    {
        return ApiResponse::data([
            'actions' => PermissionCatalog::ACTIONS,
            'resources' => collect(PermissionCatalog::RESOURCES)->map(fn (array $def, string $resource): array => [
                'resource' => $resource,
                'label' => $def['label'],
                'group' => $def['group'],
                'available' => $def['available'],
                'permissions' => array_map(fn (string $a): string => "{$resource}.{$a}", $def['actions']),
            ])->values()->all(),
        ]);
    }
}
