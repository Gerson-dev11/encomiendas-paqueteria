<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Services;

use App\Shared\Exceptions\DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

final class PricingService
{
    private const SETTING_KEY = 'price_per_lb';

    public function getGlobalPricePerLb(): float
    {
        $cacheKey = (string) config('logistics.pricing.cache_key', 'logistics:settings:price_per_lb');
        $ttl = (int) config('logistics.pricing.cache_ttl_seconds', 3600);

        return (float) Cache::remember($cacheKey, $ttl, function (): float {
            $stored = DB::table('system_settings')
                ->where('key', self::SETTING_KEY)
                ->value('value');

            if ($stored !== null && is_numeric($stored)) {
                return round((float) $stored, 2);
            }

            return round((float) config('logistics.pricing.default_price_per_lb', 5.00), 2);
        });
    }

    public function updateGlobalPricePerLb(float $pricePerLb, ?int $updatedBy = null): float
    {
        if ($pricePerLb <= 0) {
            throw new DomainException('El precio por libra debe ser mayor a cero.', 422, 'INVALID_PRICE');
        }

        $rounded = round($pricePerLb, 2);
        $now = now();

        DB::table('system_settings')->updateOrInsert(
            ['key' => self::SETTING_KEY],
            [
                'value' => number_format($rounded, 2, '.', ''),
                'updated_by' => $updatedBy,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        );

        $cacheKey = (string) config('logistics.pricing.cache_key', 'logistics:settings:price_per_lb');
        Cache::forget($cacheKey);

        return $rounded;
    }

    /**
     * @return array{rate_per_lb: float, total_price: float}
     */
    public function calculateForPounds(float $weightLb): array
    {
        $rate = $this->getGlobalPricePerLb();

        return [
            'rate_per_lb' => $rate,
            'total_price' => round($weightLb * $rate, 2),
        ];
    }
}
