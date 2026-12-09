<?php

declare(strict_types=1);

namespace App\Modules\Geography\Models;

use Illuminate\Database\Eloquent\Model;

class Country extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'code',
        'name',
        'is_active',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }
}
