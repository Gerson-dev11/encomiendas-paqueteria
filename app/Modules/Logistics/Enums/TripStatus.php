<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Enums;

enum TripStatus: string
{
    case PENDIENTE = 'pendiente';
    case INICIADO = 'iniciado';
    case EN_CAMINO = 'en_camino';
    case COMPLETADO = 'completado';

    public function canTransitionTo(self $next): bool
    {
        return match ($this) {
            self::PENDIENTE => $next === self::INICIADO,
            self::INICIADO => $next === self::EN_CAMINO || $next === self::COMPLETADO,
            self::EN_CAMINO => $next === self::COMPLETADO,
            self::COMPLETADO => false,
        };
    }
}
