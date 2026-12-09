<?php

declare(strict_types=1);

namespace App\Modules\Geography\Http\Controllers;

use App\Modules\AccessControl\Attributes\Permission;
use App\Modules\Geography\Actions\CreateRouteAction;
use App\Modules\Geography\Http\Requests\CreateRouteRequest;
use App\Modules\Geography\Models\Country;
use App\Modules\Geography\Models\DeliveryRoute;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;

final class RouteController
{
    #[Permission('routes.view')]
    public function countries(): JsonResponse
    {
        $countries = Country::query()
            ->select(['id', 'code', 'name', 'is_active'])
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return ApiResponse::ok($countries);
    }

    #[Permission('routes.view')]
    public function index(): JsonResponse
    {
        $routes = DeliveryRoute::query()
            ->select(['id', 'country_id', 'name', 'description', 'is_active', 'created_at'])
            ->with(['country:id,code,name', 'points:id,route_id,label,address,latitude,longitude,sequence_order'])
            ->orderByDesc('id')
            ->cursorPaginate(25);

        return ApiResponse::ok($routes);
    }

    #[Permission('routes.manage')]
    public function store(CreateRouteRequest $request, CreateRouteAction $action): JsonResponse
    {
        return ApiResponse::created(
            data: $action->execute($request->toDto()),
            message: 'Ruta con puntos de mapa creada correctamente.',
        );
    }
}
