<?php

namespace App\Support;

use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class ApiResponse
{
    public static function success(
        mixed $data = null,
        string $message = 'Request completed successfully.',
        int $status = Response::HTTP_OK,
        array $meta = [],
    ): JsonResponse {
        return response()->json([
            'success' => true,
            'message' => $message,
            'data' => $data,
            'meta' => self::meta($meta),
        ], $status);
    }

    public static function created(
        mixed $data = null,
        string $message = 'Resource created successfully.',
        array $meta = [],
    ): JsonResponse {
        return self::success($data, $message, Response::HTTP_CREATED, $meta);
    }

    public static function error(
        string $message = 'Request could not be processed.',
        string $errorCode = 'APPLICATION_ERROR',
        int $status = Response::HTTP_BAD_REQUEST,
        array $errors = [],
        array $meta = [],
    ): JsonResponse {
        $payload = [
            'success' => false,
            'message' => $message,
            'error_code' => $errorCode,
            'meta' => self::meta($meta),
        ];

        if ($errors !== []) {
            $payload['errors'] = $errors;
        }

        return response()->json($payload, $status);
    }

    public static function validation(
        array $errors,
        string $message = 'The given data was invalid.',
        array $meta = [],
    ): JsonResponse {
        return self::error(
            message: $message,
            errorCode: 'VALIDATION_ERROR',
            status: Response::HTTP_UNPROCESSABLE_ENTITY,
            errors: $errors,
            meta: $meta,
        );
    }

    public static function unauthorized(
        string $message = 'Authentication is required to access this resource.',
        array $errors = [],
        array $meta = [],
    ): JsonResponse {
        return self::error(
            message: $message,
            errorCode: 'UNAUTHENTICATED',
            status: Response::HTTP_UNAUTHORIZED,
            errors: $errors,
            meta: $meta,
        );
    }

    public static function forbidden(
        string $message = 'You do not have permission to perform this action.',
        string $errorCode = 'FORBIDDEN',
        array $errors = [],
        array $meta = [],
    ): JsonResponse {
        return self::error(
            message: $message,
            errorCode: $errorCode,
            status: Response::HTTP_FORBIDDEN,
            errors: $errors,
            meta: $meta,
        );
    }

    public static function notFound(
        string $message = 'The requested resource could not be found.',
        array $meta = [],
    ): JsonResponse {
        return self::error(
            message: $message,
            errorCode: 'NOT_FOUND',
            status: Response::HTTP_NOT_FOUND,
            meta: $meta,
        );
    }

    public static function exception(
        Throwable $exception,
        string $message = 'An unexpected error occurred.',
    ): JsonResponse {
        $meta = [];

        if (config('app.debug')) {
            $meta['exception'] = $exception::class;
            $meta['exception_message'] = $exception->getMessage();
        }

        return self::error(
            message: $message,
            errorCode: 'INTERNAL_SERVER_ERROR',
            status: Response::HTTP_INTERNAL_SERVER_ERROR,
            meta: $meta,
        );
    }

    protected static function meta(array $meta = []): array
    {
        return array_merge([
            'timestamp' => DateTimeHelper::toIsoString(now()),
        ], $meta);
    }
}
