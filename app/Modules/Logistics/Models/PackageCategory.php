<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Models;

use Illuminate\Database\Eloquent\Model;

class PackageCategory extends Model
{
    /** @var list<string> */
    protected $fillable = [
        'code',
        'name',
        'description',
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
