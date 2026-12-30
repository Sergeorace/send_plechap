<?php

namespace App\Shared\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

/**
 * Base controller for all Pléchap API endpoints.
 * Provides the shared JSON envelope helpers via ApiResponse.
 */
abstract class ApiController extends Controller
{
    protected function ok(mixed $data = null, ?array $meta = null, int $status = 200): JsonResponse
    {
        return ApiResponse::success($data, $meta, $status);
    }

    protected function created(mixed $data): JsonResponse
    {
        return ApiResponse::created($data);
    }

    protected function error(string $code, string $message, int $status = 400, array $details = []): JsonResponse
    {
        return ApiResponse::error($code, $message, $status, $details);
    }
}
