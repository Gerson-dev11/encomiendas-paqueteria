<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Enums;

enum TripType: string
{
    case INTERNATIONAL = 'international';
    case LOCAL_DELIVERY = 'local_delivery';
}
