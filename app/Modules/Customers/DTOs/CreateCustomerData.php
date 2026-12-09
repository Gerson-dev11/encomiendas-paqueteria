<?php

declare(strict_types=1);

namespace App\Modules\Customers\DTOs;

final readonly class CreateCustomerData
{
    public function __construct(
        public string $fullName,
        public string $phone,
        public ?string $dui = null,
        public ?int $countryId = null,
        public ?string $email = null,
        public ?string $address = null,
        public ?string $notes = null,
    ) {}
}
