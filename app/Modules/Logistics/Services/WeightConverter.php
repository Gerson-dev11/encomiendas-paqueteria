<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Services;

use App\Shared\Exceptions\DomainException;

final class WeightConverter
{
    /**
     * Converts an input weight in 'lb' or 'kg' into both units rounded to 3 decimals.
     *
     * @return array{lb: float, kg: float}
     */
    public function toBothUnits(float $value, string $unit): array
    {
        if ($value <= 0) {
            throw new DomainException('El peso debe ser mayor a cero.', 422, 'INVALID_WEIGHT');
        }

        $lbPerKg = (float) config('logistics.weight.lb_per_kg', 2.2046226218);
        $normalizedUnit = strtolower(trim($unit));

        return match ($normalizedUnit) {
            'lb', 'lbs' => [
                'lb' => round($value, 3),
                'kg' => round($value / $lbPerKg, 3),
            ],
            'kg', 'kgs' => [
                'lb' => round($value * $lbPerKg, 3),
                'kg' => round($value, 3),
            ],
            default => throw new DomainException(
                message: "Unidad de peso inválida '{$unit}'. Usa 'lb' o 'kg'.",
                statusCode: 422,
                errorCode: 'INVALID_WEIGHT_UNIT',
            ),
        };
    }
}
