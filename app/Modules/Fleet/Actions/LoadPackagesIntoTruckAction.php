<?php

declare(strict_types=1);

namespace App\Modules\Fleet\Actions;

use App\Models\User;
use App\Modules\Fleet\Models\Truck;
use App\Modules\Fleet\Services\TruckAccessGuard;
use App\Modules\Logistics\Enums\PackageStatus;
use App\Modules\Logistics\Models\Package;
use App\Shared\Exceptions\DomainException;
use Illuminate\Support\Facades\DB;

final class LoadPackagesIntoTruckAction
{
    public function __construct(
        private readonly TruckAccessGuard $truckAccessGuard,
    ) {}

    /**
     * @param  list<int>  $packageIds
     * @return array{truck_id: int, loaded_count: int, total_packages_on_truck: int, total_weight_lb: float, remaining_weight_lb: float}
     */
    public function execute(User $actor, Truck $truck, array $packageIds): array
    {
        $this->truckAccessGuard->ensureCanAccessTruck($actor, $truck);

        $uniqueIds = array_values(array_unique($packageIds));

        return DB::transaction(function () use ($truck, $uniqueIds): array {
            /** @var Truck $lockedTruck */
            $lockedTruck = Truck::query()->lockForUpdate()->findOrFail($truck->id);

            $packages = Package::query()
                ->select(['id', 'tracking_code', 'current_country_id', 'truck_id', 'weight_lb', 'status'])
                ->whereIn('id', $uniqueIds)
                ->lockForUpdate()
                ->get();

            if ($packages->count() !== count($uniqueIds)) {
                throw new DomainException('Uno o más paquetes no existen.', 404, 'PACKAGES_NOT_FOUND');
            }

            $allowedStatuses = [
                PackageStatus::RECEIVED,
                PackageStatus::ARRIVED_DESTINATION_COUNTRY,
            ];

            $incomingWeightLb = 0.0;

            foreach ($packages as $package) {
                if ($package->current_country_id !== $lockedTruck->country_id) {
                    throw new DomainException(
                        message: "El paquete {$package->tracking_code} no se encuentra en el país del camión.",
                        statusCode: 422,
                        errorCode: 'PACKAGE_WRONG_COUNTRY',
                    );
                }

                if ($package->truck_id !== null || ! in_array($package->status, $allowedStatuses, true)) {
                    throw new DomainException(
                        message: "El paquete {$package->tracking_code} no está disponible para carga en camión.",
                        statusCode: 422,
                        errorCode: 'PACKAGE_NOT_LOADABLE',
                    );
                }

                $incomingWeightLb += $package->weight_lb;
            }

            $currentStats = Package::query()
                ->where('truck_id', $lockedTruck->id)
                ->whereIn('status', [PackageStatus::LOADED_ON_TRUCK->value, PackageStatus::OUT_FOR_DELIVERY->value])
                ->selectRaw('COUNT(*) as total_count, COALESCE(SUM(weight_lb), 0) as total_weight_lb')
                ->first();

            $currentCount = (int) ($currentStats->total_count ?? 0);
            $currentWeightLb = (float) ($currentStats->total_weight_lb ?? 0.0);

            $newTotalCount = $currentCount + $packages->count();
            $newTotalWeightLb = round($currentWeightLb + $incomingWeightLb, 3);

            if ($newTotalCount > $lockedTruck->max_packages) {
                throw new DomainException(
                    message: "Capacidad máxima de paquetes excedida ({$newTotalCount}/{$lockedTruck->max_packages}).",
                    statusCode: 422,
                    errorCode: 'TRUCK_PACKAGE_CAPACITY_EXCEEDED',
                );
            }

            if ($newTotalWeightLb > $lockedTruck->max_weight_lb) {
                throw new DomainException(
                    message: "Capacidad máxima de peso excedida ({$newTotalWeightLb} lb / {$lockedTruck->max_weight_lb} lb).",
                    statusCode: 422,
                    errorCode: 'TRUCK_WEIGHT_CAPACITY_EXCEEDED',
                );
            }

            Package::query()
                ->whereIn('id', $uniqueIds)
                ->update([
                    'truck_id' => $lockedTruck->id,
                    'status' => PackageStatus::LOADED_ON_TRUCK->value,
                    'updated_at' => now(),
                ]);

            return [
                'truck_id' => $lockedTruck->id,
                'loaded_count' => $packages->count(),
                'total_packages_on_truck' => $newTotalCount,
                'total_weight_lb' => $newTotalWeightLb,
                'remaining_weight_lb' => round(max(0.0, $lockedTruck->max_weight_lb - $newTotalWeightLb), 3),
            ];
        });
    }
}
