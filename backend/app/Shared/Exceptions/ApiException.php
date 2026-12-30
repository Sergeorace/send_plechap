<?php

namespace App\Shared\Exceptions;

use App\Shared\Support\ApiResponse;
use Exception;
use Illuminate\Http\JsonResponse;

/**
 * Base exception for domain/application errors that map cleanly
 * to a JSON API error response.
 */
class ApiException extends Exception
{
    public function __construct(
        string $message,
        protected string $errorCode = 'error',
        protected int $statusCode = 400,
        protected array $details = [],
    ) {
        parent::__construct($message);
    }

    public function render(): JsonResponse
    {
        return ApiResponse::error($this->errorCode, $this->getMessage(), $this->statusCode, $this->details);
    }
}
