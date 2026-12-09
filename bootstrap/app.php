<?php

declare(strict_types=1);

use App\Modules\AccessControl\Http\Middleware\RequirePermission;
use App\Modules\Auth\Http\Middleware\AuthenticateFromSignedCookie;
use App\Shared\Exceptions\DomainException;
use App\Shared\Support\ApiResponse;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'auth.cookie' => AuthenticateFromSignedCookie::class,
            'permission' => RequirePermission::class,
        ]);

        $middleware->prependToPriorityList(
            before: AuthenticatesRequests::class,
            prepend: AuthenticateFromSignedCookie::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (DomainException $exception, Request $request) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return ApiResponse::error(
                    message: $exception->getMessage(),
                    status: $exception->statusCode,
                    errorCode: $exception->errorCode,
                );
            }

            return null;
        });
    })
    ->create();
