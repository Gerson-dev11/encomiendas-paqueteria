<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class UpdateGlobalPriceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'price_per_lb' => ['required', 'numeric', 'gt:0', 'max:9999.99'],
        ];
    }

    public function pricePerLb(): float
    {
        return (float) $this->validated('price_per_lb');
    }
}
