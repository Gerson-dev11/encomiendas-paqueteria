<?php

declare(strict_types=1);

return [
    'weight' => [
        'lb_per_kg' => 2.2046226218,
    ],

    'pricing' => [
        'default_price_per_lb' => (float) env('DEFAULT_PRICE_PER_LB', 5.00),
        'cache_key' => 'logistics:settings:price_per_lb',
        'cache_ttl_seconds' => 3600,
    ],
];
