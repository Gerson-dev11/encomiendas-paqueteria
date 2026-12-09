<?php

declare(strict_types=1);

namespace App\Modules\Customers\Models;

use App\Modules\Geography\Models\Country;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Customer extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'country_id',
        'full_name',
        'phone',
        'dui',
        'email',
        'address',
        'notes',
    ];

    /** @return BelongsTo<Country, $this> */
    public function country(): BelongsTo
    {
        return $this->belongsTo(Country::class);
    }
}
