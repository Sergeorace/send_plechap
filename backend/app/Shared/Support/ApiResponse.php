<?php

namespace App\Shared\Support;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Uniform JSON response envelope for the Pléchap API.
 *
 * Success:  { "data": ..., "meta": ...? }
 * Error:    { "error": { "code": ..., "message": ... } }
 */
final class ApiResponse
{
    public static function success(mixed $data = null, ?array $meta = null, int $status = 200): JsonResponse
    {
        $payload = ['data' => $data];

        if ($meta !== null) {
            $payload['meta'] = $meta;
        }

        return response()->json($payload, $status);
    }

    public static function created(JsonResource|array $data): JsonResponse
    {
        return self::success($data, null, 201);
    }

    public static function noContent(): JsonResponse
    {
        return response()->json(null, 204);
    }

    public static function error(string $code, string $message, int $status, array $details = []): JsonResponse
    {
        return response()->json([
            'error' => array_filter([
                'code' => $code,
                'message' => $message,
                'details' => $details ?: null,
            ]),
        ], $status);
    }
}
