<?php

declare(strict_types=1);

namespace App\Modules\Geography\Actions;

use App\Modules\Geography\DTOs\CreateRouteData;
use App\Modules\Geography\Models\DeliveryRoute;
use App\Modules\Geography\Models\RoutePoint;
use Illuminate\Support\Facades\DB;

final class CreateRouteAction
{
    public function execute(CreateRouteData $data): DeliveryRoute
    {
        return DB::transaction(function () use ($data): DeliveryRoute {
            $route = DeliveryRoute::query()->create([
                'country_id' => $data->countryId,
                'name' => trim($data->name),
                'description' => $data->description,
                'is_active' => true,
            ]);

            if ($data->points !== []) {
                $now = now();
                $rows = [];

                foreach ($data->points as $index => $point) {
                    $rows[] = [
                        'route_id' => $route->id,
                        'label' => trim($point['label']),
                        'address' => $point['address'] ?? null,
                        'latitude' => $point['latitude'],
                        'longitude' => $point['longitude'],
                        'sequence_order' => $point['sequence_order'] ?? ($index + 1),
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }

                RoutePoint::query()->insert($rows);
            }

            return $route->load(['country:id,code,name', 'points']);
        });
    }
}
