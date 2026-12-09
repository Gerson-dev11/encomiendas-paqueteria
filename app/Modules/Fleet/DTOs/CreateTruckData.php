<?php

declare(strict_types=1);

namespace App\Modules\Fleet\DTOs;

final readonly class CreateTruckData
{
    public function __construct(
        public int $countryId,
        public string $plateNumber,
        public float $maxWeight,
        public string $weightUnit,
        public int $maxPackages,
        public ?int $driverId = null,
        public ?int $routeId = null,
        public ?string $model = null,
    ) {}
}
