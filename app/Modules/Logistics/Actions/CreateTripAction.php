<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Actions;

use App\Modules\Logistics\DTOs\CreateTripData;
use App\Modules\Logistics\Enums\PackageStatus;
use App\Modules\Logistics\Enums\TripStatus;
use App\Modules\Logistics\Enums\TripType;
use App\Modules\Logistics\Models\Package;
use App\Modules\Logistics\Models\Trip;
use App\Shared\Exceptions\DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CreateTripAction
{
    public function execute(CreateTripData $data): Trip
    {
        return DB::transaction(function () use ($data): Trip {
            $trip = Trip::query()->create([
                'code' => 'VIAJE-'.now()->format('Ymd').'-'.strtoupper(Str::random(5)),
                'type' => $data->type,
                'origin_country_id' => $data->originCountryId,
                'destination_country_id' => $data->destinationCountryId,
                'truck_id' => $data->truckId,
                'route_id' => $data->routeId,
                'created_by' => $data->createdByUserId,
                'status' => TripStatus::PENDIENTE,
            ]);

            if ($data->packageIds !== []) {
                $uniqueIds = array_values(array_unique($data->packageIds));

                $validCount = Package::query()
                    ->whereIn('id', $uniqueIds)
                    ->where('current_country_id', $data->originCountryId)
                    ->whereNull('truck_id')
                    ->whereIn('status', [
                        PackageStatus::RECEIVED->value,
                        PackageStatus::ARRIVED_DESTINATION_COUNTRY->value,
                    ])
                    ->lockForUpdate()
                    ->count();

                if ($validCount !== count($uniqueIds)) {
                    throw new DomainException(
                        message: 'Todos los paquetes agregados al viaje deben estar disponibles en el país de origen del viaje.',
                        statusCode: 422,
                        errorCode: 'PACKAGES_ORIGIN_MISMATCH',
                    );
                }

                $nextPackageStatus = $data->type === TripType::INTERNATIONAL
                    ? PackageStatus::IN_TRANSIT_INTERNATIONAL->value
                    : PackageStatus::OUT_FOR_DELIVERY->value;

                Package::query()
                    ->whereIn('id', $uniqueIds)
                    ->update([
                        'trip_id' => $trip->id,
                        'status' => $nextPackageStatus,
                        'updated_at' => now(),
                    ]);
            }

            return $trip->load([
                'originCountry:id,code,name',
                'destinationCountry:id,code,name',
                'truck:id,plate_number,driver_id',
                'route:id,name',
            ]);
        });
    }
}
