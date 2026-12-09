<?php

declare(strict_types=1);

namespace App\Modules\Logistics\DTOs;

final readonly class CreatePackageData
{
    public function __construct(
        public int $categoryId,
        public int $senderId,
        public int $recipientId,
        public int $originCountryId,
        public int $destinationCountryId,
        public float $weight,
        public string $weightUnit,
        public ?string $description = null,
    ) {}
}
