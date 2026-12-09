<?php

declare(strict_types=1);

namespace App\Modules\AccessControl\Attributes;

use Attribute;

#[Attribute(Attribute::TARGET_CLASS | Attribute::TARGET_METHOD | Attribute::IS_REPEATABLE)]
final readonly class Permission
{
    /** @var list<string> */
    public array $permissions;

    public function __construct(string ...$permissions)
    {
        $this->permissions = array_values($permissions);
    }
}
