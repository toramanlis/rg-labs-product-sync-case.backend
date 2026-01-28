<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\ResourceCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Response;

trait ApiResponse
{
    /**
     * Return a success JSON response.
     *
     * @param  mixed  $data
     * @param  string|null  $message
     * @param  int  $statusCode
     * @return JsonResponse
     */
    protected function successResponse($data = null, ?string $message = null, int $statusCode = 200): JsonResponse
    {
        $response = [
            'success' => true,
        ];

        if ($data !== null) {
            $response['data'] = $data;
        }

        if ($message !== null) {
            $response['message'] = $message;
        }

        return Response::json($response, $statusCode);
    }

    /**
     * Return a paginated success JSON response.
     *
     * @param  ResourceCollection|LengthAwarePaginator  $paginator
     * @param  string|null  $message
     * @param  string|null  $sortBy
     * @param  string|null  $sortDirection
     * @return JsonResponse
     */
    protected function paginatedResponse($paginator, ?string $message = null, ?string $sortBy = null, ?string $sortDirection = null): JsonResponse
    {
        $underlyingPaginator = $paginator instanceof ResourceCollection
            ? $paginator->resource
            : $paginator;

        $response = [
            'success' => true,
            'data' => $paginator instanceof ResourceCollection
                ? $paginator->collection->all()
                : $paginator->items(),
            'meta' => [
                'page' => $underlyingPaginator->currentPage(),
                'per_page' => $underlyingPaginator->perPage(),
                'total' => $underlyingPaginator->total(),
                'last_page' => $underlyingPaginator->lastPage(),
            ],
        ];

        if ($sortBy !== null) {
            $response['meta']['sort_by'] = $sortBy;
            $response['meta']['sort_direction'] = $sortDirection ?? 'asc';
        }

        if ($message !== null) {
            $response['message'] = $message;
        }

        return Response::json($response);
    }

    /**
     * Return an error JSON response.
     *
     * @param  string  $code
     * @param  string  $message
     * @param  int  $statusCode
     * @return JsonResponse
     */
    protected function errorResponse(string $code, string $message, int $statusCode = 400): JsonResponse
    {
        return Response::json([
            'success' => false,
            'error' => [
                'code' => $code,
                'message' => $message,
            ],
        ], $statusCode);
    }
}
