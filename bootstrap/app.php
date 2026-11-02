<?php

use App\Http\Middleware\SetLocaleFromRequest;
use App\Http\Responses\ApiResponse;
use App\Support\ApiException;
use App\Support\ErrorCode;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php',
        health: '/up',
    )
    ->withBroadcasting(__DIR__.'/../routes/channels.php', ['prefix' => 'api/v1', 'middleware' => ['auth:sanctum']])
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->appendToGroup('api', SetLocaleFromRequest::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Every API error uses the envelope with a stable error code.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            return match (true) {
                $e instanceof ApiException => ApiResponse::error($e->errorCode, $e->status, $e->getMessage()),
                $e instanceof ValidationException => ApiResponse::error(
                    ErrorCode::ValidationError,
                    422,
                    $e->getMessage(),
                    collect($e->errors())->flatMap(fn (array $messages, string $field) => array_map(
                        fn (string $message) => ['field' => $field, 'message' => $message],
                        $messages,
                    ))->values()->all(),
                ),
                $e instanceof AuthenticationException => ApiResponse::error(ErrorCode::Unauthenticated, 401),
                $e instanceof AuthorizationException, $e instanceof AccessDeniedHttpException => ApiResponse::error(ErrorCode::Forbidden, 403),
                $e instanceof ModelNotFoundException, $e instanceof NotFoundHttpException => ApiResponse::error(ErrorCode::NotFound, 404),
                $e instanceof ThrottleRequestsException => ApiResponse::error(ErrorCode::TooManyRequests, 429),
                $e instanceof HttpExceptionInterface => ApiResponse::error(ErrorCode::ServerError, $e->getStatusCode()),
                default => config('app.debug') ? null : ApiResponse::error(ErrorCode::ServerError, 500),
            };
        });
    })->create();
