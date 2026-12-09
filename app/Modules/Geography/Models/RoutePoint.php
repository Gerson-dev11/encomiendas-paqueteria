<?php

declare(strict_types=1);

namespace App\Modules\Geography\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoutePoint extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'route_id',
        'label',
        'address',
        'latitude',
        'longitude',
        'sequence_order',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'sequence_order' => 'integer',
        ];
    }

    /** @return BelongsTo<DeliveryRoute, $this> */
    public function route(): BelongsTo
    {
        return $this->belongsTo(DeliveryRoute::class, 'route_id');
    }
}
