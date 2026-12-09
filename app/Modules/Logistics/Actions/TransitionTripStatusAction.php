<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Actions;

use App\Models\User;
use App\Modules\Fleet\Services\TruckAccessGuard;
use App\Modules\Logistics\Enums\PackageStatus;
use App\Modules\Logistics\Enums\TripStatus;
use App\Modules\Logistics\Enums\TripType;
use App\Modules\Logistics\Models\Package;
use App\Modules\Logistics\Models\Trip;
use App\Shared\Exceptions\DomainException;
use Illuminate\Support\Facades\DB;

final class TransitionTripStatusAction
{
    public function __construct(
        private readonly TruckAccessGuard $truckAccessGuard,
    ) {}

    public function execute(User $actor, Trip $trip, TripStatus $targetStatus): Trip
    {
        if (! $this->truckAccessGuard->canManageAll($actor)) {
            $trip->loadMissing('truck:id,driver_id');

            if ($trip->truck === null || $trip->truck->driver_id !== $actor->id) {
                throw new DomainException(
                    message: 'Solo puedes actualizar el estado de los viajes asignados a tu camión.',
                    statusCode: 403,
                    errorCode: 'TRIP_ACCESS_DENIED',
                );
            }
        }

        return DB::transaction(function () use ($trip, $targetStatus): Trip {
            /** @var Trip $lockedTrip */
            $lockedTrip = Trip::query()->lockForUpdate()->findOrFail($trip->id);

            if (! $lockedTrip->status->canTransitionTo($targetStatus)) {
                throw new DomainException(
                    message: "Transición de estado inválida: de '{$lockedTrip->status->value}' a '{$targetStatus->value}'.",
                    statusCode: 422,
                    errorCode: 'INVALID_TRIP_TRANSITION',
                );
            }

            $now = now();
            $updates = ['status' => $targetStatus];

            if ($targetStatus === TripStatus::INICIADO && $lockedTrip->started_at === null) {
                $updates['started_at'] = $now;
            }

            if ($targetStatus === TripStatus::COMPLETADO) {
                $updates['completed_at'] = $now;
            }

            $lockedTrip->forceFill($updates)->save();

            // Bulk package country/status update when trip completes
            if ($targetStatus === TripStatus::COMPLETADO) {
                if ($lockedTrip->type === TripType::INTERNATIONAL) {
                    Package::query()
                        ->where('trip_id', $lockedTrip->id)
                        ->update([
                            'current_country_id' => $lockedTrip->destination_country_id,
                            'truck_id' => null,
                            'status' => PackageStatus::ARRIVED_DESTINATION_COUNTRY->value,
                            'updated_at' => $now,
                        ]);
                } else {
                    Package::query()
                        ->where('trip_id', $lockedTrip->id)
                        ->update([
                            'status' => PackageStatus::DELIVERED->value,
                            'updated_at' => $now,
                        ]);
                }
            }

            return $lockedTrip->fresh(['originCountry:id,code,name', 'destinationCountry:id,code,name', 'truck:id,plate_number']);
        });
    }
}
