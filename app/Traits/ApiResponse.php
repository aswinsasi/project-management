<?php

namespace App\Traits;

use Illuminate\Http\JsonResponse;

/**
 * ApiResponse Trait
 *
 * Provides a consistent JSON response format for ALL API endpoints.
 * Every controller uses this trait so responses always follow the same structure:
 *
 * Success: { "success": true,  "message": "...", "data": {...}, "meta": {...} }
 * Error:   { "success": false, "message": "...", "errors": {...} }
 *
 * This ensures the frontend/client can always rely on:
 * - `success` (boolean) to check if the request worked
 * - `message` (string) for user-friendly feedback
 * - `data` (object/array) for the actual payload
 * - `meta` (object) for pagination info (when applicable)
 * - `errors` (object) for validation error details
 */
trait ApiResponse
{
    /**
     * Return a success response.
     *
     * @param mixed       $data    The response payload (resource, collection, null)
     * @param string      $message Human-readable success message
     * @param int         $code    HTTP status code (200, 201, etc.)
     * @param array|null  $meta    Optional pagination or extra metadata
     */
    protected function success(
        mixed $data = null,
        string $message = 'Request successful.',
        int $code = 200,
        ?array $meta = null
    ): JsonResponse {
        $response = [
            'success' => true,
            'message' => $message,
            'data'    => $data,
        ];

        if ($meta !== null) {
            $response['meta'] = $meta;
        }

        return response()->json($response, $code);
    }

    /**
     * Return an error response.
     *
     * @param string     $message Human-readable error message
     * @param int        $code    HTTP status code (400, 401, 403, 404, 422, 500)
     * @param array|null $errors  Optional field-level error details
     */
    protected function error(
        string $message = 'Something went wrong.',
        int $code = 400,
        ?array $errors = null
    ): JsonResponse {
        $response = [
            'success' => false,
            'message' => $message,
        ];

        if ($errors !== null) {
            $response['errors'] = $errors;
        }

        return response()->json($response, $code);
    }

    /**
     * Helper to build pagination meta from a Laravel paginator.
     */
    protected function paginationMeta($paginator): array
    {
        return [
            'current_page' => $paginator->currentPage(),
            'last_page'    => $paginator->lastPage(),
            'per_page'     => $paginator->perPage(),
            'total'        => $paginator->total(),
        ];
    }
}
