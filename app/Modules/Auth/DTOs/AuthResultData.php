<?php

declare(strict_types=1);

namespace App\Modules\Auth\DTOs;

use App\Models\User;
use Symfony\Component\HttpFoundation\Cookie;

final readonly class AuthResultData
{
    /**
     * @param  list<string>  $permissions
     */
    public function __construct(
        public User $user,
        public array $permissions,
        public Cookie $cookie,
    ) {}
}
