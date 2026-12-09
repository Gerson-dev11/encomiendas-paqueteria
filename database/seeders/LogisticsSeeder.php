<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Geography\Models\Country;
use App\Modules\Logistics\Models\PackageCategory;
use App\Modules\Logistics\Services\PricingService;
use Illuminate\Database\Seeder;

class LogisticsSeeder extends Seeder
{
    public function run(): void
    {
        $countries = [
            ['code' => 'SV', 'name' => 'El Salvador'],
            ['code' => 'US', 'name' => 'Estados Unidos'],
        ];

        foreach ($countries as $country) {
            Country::query()->updateOrCreate(
                ['code' => $country['code']],
                ['name' => $country['name'], 'is_active' => true],
            );
        }

        $categories = [
            ['code' => 'seco', 'name' => 'Seco', 'description' => 'Paquetería seca estándar'],
            ['code' => 'frio', 'name' => 'Frío', 'description' => 'Productos refrigerados'],
            ['code' => 'congelado', 'name' => 'Congelado', 'description' => 'Productos con cadena de congelación'],
        ];

        foreach ($categories as $category) {
            PackageCategory::query()->updateOrCreate(
                ['code' => $category['code']],
                [
                    'name' => $category['name'],
                    'description' => $category['description'],
                    'is_active' => true,
                ],
            );
        }

        app(PricingService::class)->updateGlobalPricePerLb(
            (float) config('logistics.pricing.default_price_per_lb', 5.00),
        );
    }
}
