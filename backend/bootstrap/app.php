<?php

use App\Exceptions\BusinessException;
use App\Exceptions\ForbiddenException;
use App\Http\Middleware\EnsureApiAuthenticated;
use App\Support\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

$shouldRenderJson = static fn (Request $request, Throwable $exception): bool => $request->expectsJson() || $request->is('api/*');

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'api.auth' => EnsureApiAuthenticated::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) use ($shouldRenderJson): void {
        $exceptions->shouldRenderJsonWhen($shouldRenderJson);

        $exceptions->render(function (ValidationException $exception, Request $request) use ($shouldRenderJson) {
            if (! $shouldRenderJson($request, $exception)) {
                return null;
            }

            return ApiResponse::validation($exception->errors(), $exception->getMessage());
        });

        $exceptions->render(function (AuthenticationException $exception, Request $request) use ($shouldRenderJson) {
            if (! $shouldRenderJson($request, $exception)) {
                return null;
            }

            return ApiResponse::unauthorized($exception->getMessage());
        });

        $exceptions->render(function (ForbiddenException $exception, Request $request) use ($shouldRenderJson) {
            if (! $shouldRenderJson($request, $exception)) {
                return null;
            }

            return ApiResponse::forbidden(
                $exception->getMessage(),
                $exception->errorCode(),
                $exception->errors(),
                $exception->meta(),
            );
        });

        $exceptions->render(function (AuthorizationException $exception, Request $request) use ($shouldRenderJson) {
            if (! $shouldRenderJson($request, $exception)) {
                return null;
            }

            return ApiResponse::forbidden($exception->getMessage());
        });



        $exceptions->render(function (BusinessException $exception, Request $request) use ($shouldRenderJson) {
            if (! $shouldRenderJson($request, $exception)) {
                return null;
            }

            return ApiResponse::error(
                message: $exception->getMessage(),
                errorCode: $exception->errorCode(),
                status: $exception->status(),
                errors: $exception->errors(),
                meta: $exception->meta(),
            );
        });

        $exceptions->render(function (ModelNotFoundException $exception, Request $request) use ($shouldRenderJson) {
            if (! $shouldRenderJson($request, $exception)) {
                return null;
            }

            return ApiResponse::notFound();
        });

        $exceptions->render(function (NotFoundHttpException $exception, Request $request) use ($shouldRenderJson) {
            if (! $shouldRenderJson($request, $exception)) {
                return null;
            }

            return ApiResponse::notFound();
        });

        $exceptions->render(function (MethodNotAllowedHttpException $exception, Request $request) use ($shouldRenderJson) {
            if (! $shouldRenderJson($request, $exception)) {
                return null;
            }

            return ApiResponse::error(
                message: 'The requested HTTP method is not supported for this endpoint.',
                errorCode: 'METHOD_NOT_ALLOWED',
                status: 405,
            );
        });

        $exceptions->render(function (Throwable $exception, Request $request) use ($shouldRenderJson) {
            if (! $shouldRenderJson($request, $exception)) {
                return null;
            }

            return ApiResponse::exception($exception);
        });
    })->create();


