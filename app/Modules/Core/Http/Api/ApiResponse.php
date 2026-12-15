<?php

declare(strict_types=1);

namespace App\Modules\Core\Http\Api;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\JsonResponse;

/**
 * Format JSON standard de l'API v1 (voir docs/API_STRATEGY.md) :
 *  - succès : {"data": …, "meta": {…}?, "links": {…}?}
 *  - erreur : {"message": "…", "code": "…", "errors": {…}?}
 */
final class ApiResponse
{
    /**
     * @param  array<string, mixed>  $meta
     */
    public static function data(mixed $data, int $status = 200, array $meta = []): JsonResponse
    {
        return response()->json(['data' => $data] + ($meta === [] ? [] : ['meta' => $meta]), $status);
    }

    /**
     * @template TItem
     *
     * @param  LengthAwarePaginator<int, TItem>  $page
     * @param  callable(TItem): array<string, mixed>  $map
     */
    public static function paginated(LengthAwarePaginator $page, callable $map): JsonResponse
    {
        return response()->json([
            'data' => array_map($map, $page->items()),
            'meta' => ['current_page' => $page->currentPage(), 'last_page' => $page->lastPage(), 'per_page' => $page->perPage(), 'total' => $page->total()],
            'links' => ['prev' => $page->previousPageUrl(), 'next' => $page->nextPageUrl()],
        ]);
    }

    public static function message(string $message, int $status = 200): JsonResponse
    {
        return response()->json(['data' => ['message' => $message]], $status);
    }

    /**
     * @param  array<string, list<string>>  $errors
     */
    public static function error(string $message, string $code, int $status, array $errors = []): JsonResponse
    {
        return response()->json(['message' => $message, 'code' => $code] + ($errors === [] ? [] : ['errors' => $errors]), $status);
    }
}
