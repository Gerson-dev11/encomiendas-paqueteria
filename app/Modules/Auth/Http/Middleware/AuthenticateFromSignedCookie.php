<?php

declare(strict_types=1);

namespace App\Modules\Auth\Http\Middleware;

use App\Modules\Auth\Services\SignedCookieService;
use App\Shared\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class AuthenticateFromSignedCookie
{
    public function __construct(
        private readonly SignedCookieService $cookieService,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($this->cookieService->hasCookie($request)) {
            $token = $this->cookieService->extractToken($request);

            if ($token === null) {
                return ApiResponse::error(
                    message: 'La cookie de autenticación es inválida o fue alterada.',
                    status: 401,
                    errorCode: 'INVALID_AUTH_COOKIE',
                );
            }

            if (! $request->bearerToken()) {
                $request->headers->set('Authorization', 'Bearer '.$token);
            }
        }

        return $next($request);
    }
}
