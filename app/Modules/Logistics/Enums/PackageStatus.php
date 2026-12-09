<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Enums;

enum PackageStatus: string
{
    case RECEIVED = 'received';
    case IN_TRANSIT_INTERNATIONAL = 'in_transit_international';
    case ARRIVED_DESTINATION_COUNTRY = 'arrived_destination_country';
    case LOADED_ON_TRUCK = 'loaded_on_truck';
    case OUT_FOR_DELIVERY = 'out_for_delivery';
    case DELIVERED = 'delivered';
}
