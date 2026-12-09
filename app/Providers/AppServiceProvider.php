<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\User;
use App\Modules\AccessControl\Services\PermissionResolver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        EncryptCookies::except((string) config('security.cookie.name', 'enc_auth_token'));

        RateLimiter::for('auth-login', function (Request $request): Limit {
            $email = mb_strtolower((string) $request->input('email', ''));

            return Limit::perMinute(10)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('api', function (Request $request): Limit {
            return Limit::perMinute(120)->by(
                (string) ($request->user()?->id ?? $request->ip()),
            );
        });

        Gate::before(function (User $user, string $ability): ?bool {
            if (! $user->is_active) {
                return false;
            }

            return app(PermissionResolver::class)->hasPermission($user, $ability) ? true : null;
        });
    }
}
