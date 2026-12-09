<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Models;

use App\Modules\Customers\Models\Customer;
use App\Modules\Fleet\Models\Truck;
use App\Modules\Geography\Models\Country;
use App\Modules\Logistics\Enums\PackageStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Package extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'tracking_code',
        'category_id',
        'sender_id',
        'recipient_id',
        'origin_country_id',
        'destination_country_id',
        'current_country_id',
        'trip_id',
        'truck_id',
        'weight_lb',
        'weight_kg',
        'rate_per_lb',
        'total_price',
        'description',
        'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'weight_lb' => 'float',
            'weight_kg' => 'float',
            'rate_per_lb' => 'float',
            'total_price' => 'float',
            'status' => PackageStatus::class,
        ];
    }

    /** @return BelongsTo<PackageCategory, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(PackageCategory::class, 'category_id');
    }

    /** @return BelongsTo<Customer, $this> */
    public function sender(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'sender_id');
    }

    /** @return BelongsTo<Customer, $this> */
    public function recipient(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'recipient_id');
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

    /** @return BelongsTo<Country, $this> */
    public function currentCountry(): BelongsTo
    {
        return $this->belongsTo(Country::class, 'current_country_id');
    }

    /** @return BelongsTo<Trip, $this> */
    public function trip(): BelongsTo
    {
        return $this->belongsTo(Trip::class);
    }

    /** @return BelongsTo<Truck, $this> */
    public function truck(): BelongsTo
    {
        return $this->belongsTo(Truck::class);
    }
}
