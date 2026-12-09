<?php

declare(strict_types=1);

namespace App\Modules\Logistics\DTOs;

use App\Modules\Logistics\Enums\TripType;

final readonly class CreateTripData
{
    /**
     * @param  list<int>  $packageIds
     */
    public function __construct(
        public TripType $type,
        public int $originCountryId,
        public int $destinationCountryId,
        public int $createdByUserId,
        public ?int $truckId = null,
        public ?int $routeId = null,
        public array $packageIds = [],
    ) {}
}
