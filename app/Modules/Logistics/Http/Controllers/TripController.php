<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Http\Controllers;

use App\Models\User;
use App\Modules\AccessControl\Attributes\Permission;
use App\Modules\Fleet\Services\TruckAccessGuard;
use App\Modules\Logistics\Actions\CreateTripAction;
use App\Modules\Logistics\Actions\TransitionTripStatusAction;
use App\Modules\Logistics\Http\Requests\CreateTripRequest;
use App\Modules\Logistics\Http\Requests\UpdateTripStatusRequest;
use App\Modules\Logistics\Models\Trip;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class TripController
{
    #[Permission('trips.view', 'trucks.view_assigned')]
    public function index(Request $request, TruckAccessGuard $accessGuard): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $trips = Trip::query()
            ->select([
                'id',
                'code',
                'type',
                'origin_country_id',
                'destination_country_id',
                'truck_id',
                'route_id',
                'status',
                'started_at',
                'completed_at',
                'created_at',
            ])
            ->with([
                'originCountry:id,code,name',
                'destinationCountry:id,code,name',
                'truck:id,plate_number,driver_id',
                'route:id,name',
            ])
            ->when(! $accessGuard->canManageAll($actor), function ($query) use ($actor): void {
                $query->whereHas('truck', fn ($t) => $t->where('driver_id', $actor->id));
            })
            ->orderByDesc('id')
            ->cursorPaginate(25);

        return ApiResponse::ok($trips);
    }

    #[Permission('trips.manage')]
    public function store(CreateTripRequest $request, CreateTripAction $action): JsonResponse
    {
        return ApiResponse::created(
            data: $action->execute($request->toDto()),
            message: 'Viaje creado correctamente.',
        );
    }

    #[Permission('trips.update_status', 'trips.manage')]
    public function updateStatus(
        UpdateTripStatusRequest $request,
        Trip $trip,
        TransitionTripStatusAction $action,
    ): JsonResponse {
        /** @var User $actor */
        $actor = $request->user();

        return ApiResponse::ok(
            data: $action->execute($actor, $trip, $request->targetStatus()),
            message: 'Estado del viaje actualizado correctamente.',
        );
    }
}
