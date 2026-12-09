<?php

declare(strict_types=1);

namespace App\Modules\Fleet\Actions;

use App\Modules\Fleet\DTOs\CreateTruckData;
use App\Modules\Fleet\Models\Truck;
use App\Modules\Logistics\Services\WeightConverter;

final class CreateTruckAction
{
    public function __construct(
        private readonly WeightConverter $weightConverter,
    ) {}

    public function execute(CreateTruckData $data): Truck
    {
        $weights = $this->weightConverter->toBothUnits($data->maxWeight, $data->weightUnit);

        return Truck::query()->create([
            'country_id' => $data->countryId,
            'driver_id' => $data->driverId,
            'route_id' => $data->routeId,
            'plate_number' => strtoupper(trim($data->plateNumber)),
            'model' => $data->model !== null ? trim($data->model) : null,
            'max_weight_lb' => round($weights['lb'], 2),
            'max_weight_kg' => round($weights['kg'], 2),
            'max_packages' => $data->maxPackages,
            'is_active' => true,
        ])->load(['country:id,code,name', 'driver:id,name,email', 'route:id,name']);
    }
}
