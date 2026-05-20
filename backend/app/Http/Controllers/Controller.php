<?php

namespace App\Http\Controllers;

use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

abstract class Controller
{
    protected function success(
        mixed $data = null,
        string $message = 'Request completed successfully.',
        int $status = 200,
        array $meta = [],
    ): JsonResponse {
        return ApiResponse::success($data, $message, $status, $meta);
    }

    protected function created(
        mixed $data = null,
        string $message = 'Resource created successfully.',
        array $meta = [],
    ): JsonResponse {
        return ApiResponse::created($data, $message, $meta);
    }
}
