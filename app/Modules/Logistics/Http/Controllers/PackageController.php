<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Http\Controllers;

use App\Models\User;
use App\Modules\AccessControl\Attributes\Permission;
use App\Modules\Fleet\Models\Truck;
use App\Modules\Fleet\Services\TruckAccessGuard;
use App\Modules\Logistics\Actions\CreatePackageAction;
use App\Modules\Logistics\Enums\PackageStatus;
use App\Modules\Logistics\Http\Requests\CreatePackageRequest;
use App\Modules\Logistics\Models\Package;
use App\Modules\Logistics\Models\PackageCategory;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PackageController
{
    #[Permission('packages.view', 'trucks.view_assigned')]
    public function categories(): JsonResponse
    {
        $categories = PackageCategory::query()
            ->select(['id', 'code', 'name', 'description'])
            ->where('is_active', true)
            ->orderBy('id')
            ->get();

        return ApiResponse::ok($categories);
    }

    #[Permission('packages.view', 'trucks.view_assigned')]
    public function index(Request $request, TruckAccessGuard $accessGuard): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $query = Package::query()
            ->select([
                'id',
                'tracking_code',
                'category_id',
                'sender_id',
                'recipient_id',
                'origin_country_id',
                'destination_country_id',
                'current_country_id',
                'trip_id',
                'truck_id',
                'weight_lb',
                'weight_kg',
                'rate_per_lb',
                'total_price',
                'status',
                'created_at',
            ])
            ->with([
                'category:id,code,name',
                'originCountry:id,code,name',
                'destinationCountry:id,code,name',
                'currentCountry:id,code,name',
            ]);

        if (! $accessGuard->canManageAll($actor)) {
            $driverTrucks = Truck::query()
                ->select(['id', 'country_id'])
                ->where('driver_id', $actor->id)
                ->where('is_active', true)
                ->get();

            $truckIds = $driverTrucks->pluck('id')->all();
            $countryIds = $driverTrucks->pluck('country_id')->unique()->all();

            $query->where(function ($sub) use ($truckIds, $countryIds): void {
                $sub->whereIn('truck_id', $truckIds)
                    ->orWhere(function ($available) use ($countryIds): void {
                        $available->whereNull('truck_id')
                            ->whereIn('current_country_id', $countryIds)
                            ->whereIn('status', [
                                PackageStatus::RECEIVED->value,
                                PackageStatus::ARRIVED_DESTINATION_COUNTRY->value,
                            ]);
                    });
            });
        }

        if ($request->filled('current_country_id')) {
            $query->where('current_country_id', (int) $request->query('current_country_id'));
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->query('category_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', (string) $request->query('status'));
        }

        if ($request->boolean('unassigned_to_truck')) {
            $query->whereNull('truck_id')
                ->whereIn('status', [
                    PackageStatus::RECEIVED->value,
                    PackageStatus::ARRIVED_DESTINATION_COUNTRY->value,
                ]);
        }

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $query->where(function ($sub) use ($search): void {
                $sub->where('tracking_code', 'like', "%{$search}%")
                    ->orWhereHas('sender', function ($customer) use ($search): void {
                        $customer->where('full_name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    })
                    ->orWhereHas('recipient', function ($customer) use ($search): void {
                        $customer->where('full_name', 'like', "%{$search}%")
                            ->orWhere('phone', 'like', "%{$search}%");
                    });
            });
        }

        return ApiResponse::ok($query->orderByDesc('id')->cursorPaginate(25));
    }

    #[Permission('packages.create')]
    public function store(CreatePackageRequest $request, CreatePackageAction $action): JsonResponse
    {
        return ApiResponse::created(
            data: $action->execute($request->toDto()),
            message: 'Paquete registrado con cálculo automático por libra.',
        );
    }
}
