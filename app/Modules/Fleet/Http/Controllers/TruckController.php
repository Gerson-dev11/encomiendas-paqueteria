<?php

declare(strict_types=1);

namespace App\Modules\Fleet\Http\Controllers;

use App\Models\User;
use App\Modules\AccessControl\Attributes\Permission;
use App\Modules\Fleet\Actions\CreateTruckAction;
use App\Modules\Fleet\Actions\LoadPackagesIntoTruckAction;
use App\Modules\Fleet\Actions\StartTruckRouteAction;
use App\Modules\Fleet\Http\Requests\CreateTruckRequest;
use App\Modules\Fleet\Http\Requests\LoadTruckPackagesRequest;
use App\Modules\Fleet\Models\Truck;
use App\Modules\Fleet\Services\TruckAccessGuard;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class TruckController
{
    #[Permission('trucks.view_assigned', 'trucks.manage_all')]
    public function index(Request $request, TruckAccessGuard $accessGuard): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $trucks = Truck::query()
            ->select([
                'id',
                'country_id',
                'driver_id',
                'route_id',
                'plate_number',
                'model',
                'max_weight_lb',
                'max_weight_kg',
                'max_packages',
                'is_active',
            ])
            ->with([
                'country:id,code,name',
                'driver:id,name,email',
                'route:id,name',
                'route.points:id,route_id,label,address,latitude,longitude,sequence_order',
            ])
            ->when(! $accessGuard->canManageAll($actor), fn ($q) => $q->where('driver_id', $actor->id))
            ->orderByDesc('id')
            ->cursorPaginate(25);

        return ApiResponse::ok($trucks);
    }

    #[Permission('trucks.view_assigned', 'trucks.manage_all')]
    public function show(Request $request, Truck $truck, TruckAccessGuard $accessGuard): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $accessGuard->ensureCanAccessTruck($actor, $truck);

        return ApiResponse::ok(
            $truck->load([
                'country:id,code,name',
                'driver:id,name,email',
                'route:id,name',
                'route.points:id,route_id,label,address,latitude,longitude,sequence_order',
            ]),
        );
    }

    #[Permission('trucks.manage_all')]
    public function store(CreateTruckRequest $request, CreateTruckAction $action): JsonResponse
    {
        return ApiResponse::created(
            data: $action->execute($request->toDto()),
            message: 'Camión registrado correctamente.',
        );
    }

    #[Permission('trucks.load_packages', 'trucks.manage_all')]
    public function loadPackages(
        LoadTruckPackagesRequest $request,
        Truck $truck,
        LoadPackagesIntoTruckAction $action,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();

        return ApiResponse::ok(
            data: $action->execute($actor, $truck, $request->packageIds()),
            message: 'Paquetes cargados al camión correctamente.',
        );
    }

    #[Permission('trucks.start_route', 'trucks.manage_all')]
    public function startRoute(
        Request $request,
        Truck $truck,
        StartTruckRouteAction $action,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();

        return ApiResponse::created(
            data: $action->execute($actor, $truck),
            message: 'Ruta del camión iniciada correctamente.',
        );
    }
}
