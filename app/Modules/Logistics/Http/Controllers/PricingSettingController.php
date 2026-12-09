<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Http\Controllers;

use App\Models\User;
use App\Modules\AccessControl\Attributes\Permission;
use App\Modules\Logistics\Http\Requests\UpdateGlobalPriceRequest;
use App\Modules\Logistics\Services\PricingService;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PricingSettingController
{
    #[Permission('packages.view', 'settings.manage_pricing')]
    public function show(PricingService $pricingService): JsonResponse
    {
        return ApiResponse::ok([
            'price_per_lb' => $pricingService->getGlobalPricePerLb(),
        ]);
    }

    #[Permission('settings.manage_pricing')]
    public function update(UpdateGlobalPriceRequest $request, PricingService $pricingService): JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        return ApiResponse::ok(
            data: [
                'price_per_lb' => $pricingService->updateGlobalPricePerLb($request->pricePerLb(), $actor->id),
            ],
            message: 'Precio global por libra actualizado correctamente.',
        );
    }
}
