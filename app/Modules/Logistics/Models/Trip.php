<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Models;

use App\Models\User;
use App\Modules\Fleet\Models\Truck;
use App\Modules\Geography\Models\Country;
use App\Modules\Geography\Models\DeliveryRoute;
use App\Modules\Logistics\Enums\TripStatus;
use App\Modules\Logistics\Enums\TripType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Trip extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'code',
        'type',
        'origin_country_id',
        'destination_country_id',
        'truck_id',
        'route_id',
        'created_by',
        'status',
        'started_at',
        'completed_at',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'type' => TripType::class,
            'status' => TripStatus::class,
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Country, $this> */
    public function originCountry(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'origin_country_id');
    }

    /** @return BelongsTo<Country, $this> */
    public function destinationCountry(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'destination_country_id');
    }

    /** @return BelongsTo<Truck, $this> */
    public function truck(): BelongsTo
    {
        return $this->belongsTo(Truck::class);
    }

    /** @return BelongsTo<DeliveryRoute, $this> */
    public function route(): BelongsTo
    {
        return $this->belongsTo(DeliveryRoute::class, 'route_id');
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** @return HasMany<Package, $this> */
    public function packages(): HasMany
    {
        return $this->hasMany(Package::class);
    }
}
