<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Actions;

use App\Modules\Logistics\DTOs\CreatePackageData;
use App\Modules\Logistics\Enums\PackageStatus;
use App\Modules\Logistics\Models\Package;
use App\Modules\Logistics\Services\PricingService;
use App\Modules\Logistics\Services\WeightConverter;
use Illuminate\Support\Str;

final class CreatePackageAction
{
    public function __construct(
        private readonly WeightConverter $weightConverter,
        private readonly PricingService $pricingService,
    ) {}

    public function execute(CreatePackageData $data): Package
    {
        $weights = $this->weightConverter->toBothUnits($data->weight, $data->weightUnit);
        $pricing = $this->pricingService->calculateForPounds($weights['lb']);

        return Package::query()->create([
            'tracking_code' => 'ENC-'.now()->format('Ymd').'-'.strtoupper(Str::random(6)),
            'category_id' => $data->categoryId,
            'sender_id' => $data->senderId,
            'recipient_id' => $data->recipientId,
            'origin_country_id' => $data->originCountryId,
            'destination_country_id' => $data->destinationCountryId,
            'current_country_id' => $data->originCountryId,
            'weight_lb' => $weights['lb'],
            'weight_kg' => $weights['kg'],
            'rate_per_lb' => $pricing['rate_per_lb'],
            'total_price' => $pricing['total_price'],
            'description' => $data->description !== null ? trim($data->description) : null,
            'status' => PackageStatus::RECEIVED,
        ])->load([
            'category:id,code,name',
            'sender:id,full_name,phone',
            'recipient:id,full_name,phone',
            'originCountry:id,code,name',
            'destinationCountry:id,code,name',
            'currentCountry:id,code,name',
        ]);
    }
}
