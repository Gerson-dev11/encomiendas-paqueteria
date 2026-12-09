<?php

declare(strict_types=1);

namespace App\Modules\Fleet\Actions;

use App\Models\User;
use App\Modules\Fleet\Models\Truck;
use App\Modules\Fleet\Services\TruckAccessGuard;
use App\Modules\Logistics\Enums\PackageStatus;
use App\Modules\Logistics\Enums\TripStatus;
use App\Modules\Logistics\Enums\TripType;
use App\Modules\Logistics\Models\Package;
use App\Modules\Logistics\Models\Trip;
use App\Shared\Exceptions\DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class StartTruckRouteAction
{
    public function __construct(
        private readonly TruckAccessGuard $truckAccessGuard,
    ) {}

    public function execute(User $actor, Truck $truck): Trip
    {
        $this->truckAccessGuard->ensureCanAccessTruck($actor, $truck);

        if ($truck->route_id === null) {
            throw new DomainException(
                message: 'El camión no tiene una ruta asignada.',
                statusCode: 422,
                errorCode: 'TRUCK_ROUTE_MISSING',
            );
        }

        return DB::transaction(function () use ($actor, $truck): Trip {
            /** @var Truck $lockedTruck */
            $lockedTruck = Truck::query()->lockForUpdate()->findOrFail($truck->id);

            $hasActiveTrip = Trip::query()
                ->where('truck_id', $lockedTruck->id)
                ->where('type', TripType::LOCAL_DELIVERY->value)
                ->whereIn('status', [TripStatus::INICIADO->value, TripStatus::EN_CAMINO->value])
                ->lockForUpdate()
                ->exists();

            if ($hasActiveTrip) {
                throw new DomainException(
                    message: 'El camión ya tiene un viaje local activo (iniciado o en camino).',
                    statusCode: 422,
                    errorCode: 'TRUCK_ACTIVE_TRIP_EXISTS',
                );
            }

            $loadedCount = Package::query()
                ->where('truck_id', $lockedTruck->id)
                ->where('status', PackageStatus::LOADED_ON_TRUCK->value)
                ->lockForUpdate()
                ->count();

            if ($loadedCount === 0) {
                throw new DomainException(
                    message: 'Debes cargar al menos un paquete en el camión antes de iniciar la ruta.',
                    statusCode: 422,
                    errorCode: 'TRUCK_EMPTY',
                );
            }

            $trip = Trip::query()->create([
                'code' => 'RUTA-'.strtoupper(Str::random(8)),
                'type' => TripType::LOCAL_DELIVERY,
                'origin_country_id' => $lockedTruck->country_id,
                'destination_country_id' => $lockedTruck->country_id,
                'truck_id' => $lockedTruck->id,
                'route_id' => $lockedTruck->route_id,
                'created_by' => $actor->id,
                'status' => TripStatus::INICIADO,
                'started_at' => now(),
            ]);

            Package::query()
                ->where('truck_id', $lockedTruck->id)
                ->where('status', PackageStatus::LOADED_ON_TRUCK->value)
                ->update([
                    'trip_id' => $trip->id,
                    'status' => PackageStatus::OUT_FOR_DELIVERY->value,
                    'updated_at' => now(),
                ]);

            return $trip->load([
                'truck:id,plate_number,driver_id',
                'route:id,name',
                'route.points:id,route_id,label,address,latitude,longitude,sequence_order',
            ]);
        });
    }
}
