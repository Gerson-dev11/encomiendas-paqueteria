<?php

declare(strict_types=1);

namespace App\Modules\Auth\Actions;

use App\Models\User;
use App\Modules\Auth\Services\SignedCookieService;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Cookie;

final class LogoutAction
{
    public function __construct(
        private readonly SignedCookieService $cookieService,
    ) {}

    public function execute(User $user): Cookie
    {
        $token = $user->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return $this->cookieService->makeExpiredCookie();
    }
}
