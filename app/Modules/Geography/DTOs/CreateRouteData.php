<?php

declare(strict_types=1);

namespace App\Modules\Geography\DTOs;

final readonly class CreateRouteData
{
    /**
     * @param  list<array{label: string, address?: string|null, latitude: float, longitude: float, sequence_order?: int}>  $points
     */
    public function __construct(
        public int $countryId,
        public string $name,
        public ?string $description,
        public array $points,
    ) {}
}
