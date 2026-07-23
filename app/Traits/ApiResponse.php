<?php

namespace App\Traits;

use App\Enums\ResponseStatus;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;

trait ApiResponse
{
    /**
     * Return a success JSON response.
     */
    public function success(mixed $data = null, string $message = '', int $code = 200): JsonResponse
    {
        return response()->json([
            'status' => ResponseStatus::SUCCESS->value,
            'message' => $message ?: __('messages.success'),
            'data' => $data,
        ], $code);
    }

    /**
     * Return an error JSON response.
     */
    public function error(string $message = '', int $code = 400, array $errors = []): JsonResponse
    {
        $response = [
            'status' => ResponseStatus::ERROR->value,
            'message' => $message ?: __('messages.error'),
        ];

        if (!empty($errors)) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $code);
    }

    /**
     * Return a paginated JSON response.
     */
    public function paginated(mixed $query, string $resourceClass, int $perPage = 15): JsonResponse
    {
        $paginator = $query instanceof LengthAwarePaginator
            ? $query
            : $query->paginate($perPage);

        $resource = $resourceClass::collection($paginator);

        return response()->json([
            'status' => ResponseStatus::SUCCESS->value,
            'data' => $resource->items(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
            'links' => [
                'first' => $paginator->url(1),
                'last' => $paginator->url($paginator->lastPage()),
                'prev' => $paginator->previousPageUrl(),
                'next' => $paginator->nextPageUrl(),
            ],
        ]);
    }

    /**
     * Return a no content response.
     */
    public function noContent(): JsonResponse
    {
        return response()->json(null, 204);
    }
}
