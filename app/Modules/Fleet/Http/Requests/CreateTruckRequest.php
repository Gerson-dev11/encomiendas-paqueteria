<?php

declare(strict_types=1);

namespace App\Modules\Fleet\Http\Requests;

use App\Modules\Fleet\DTOs\CreateTruckData;
use Illuminate\Foundation\Http\FormRequest;

final class CreateTruckRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'country_id' => ['required', 'integer', 'exists:countries,id'],
            'driver_id' => ['nullable', 'integer', 'exists:users,id'],
            'route_id' => ['nullable', 'integer', 'exists:routes,id'],
            'plate_number' => ['required', 'string', 'max:32', 'unique:trucks,plate_number'],
            'model' => ['nullable', 'string', 'max:100'],
            'max_weight' => ['required', 'numeric', 'gt:0'],
            'weight_unit' => ['required', 'string', 'in:lb,kg'],
            'max_packages' => ['required', 'integer', 'min:1'],
        ];
    }

    public function toDto(): CreateTruckData
    {
        return new CreateTruckData(
            countryId: (int) $this->validated('country_id'),
            plateNumber: (string) $this->validated('plate_number'),
            maxWeight: (float) $this->validated('max_weight'),
            weightUnit: (string) $this->validated('weight_unit'),
            maxPackages: (int) $this->validated('max_packages'),
            driverId: $this->validated('driver_id') !== null ? (int) $this->validated('driver_id') : null,
            routeId: $this->validated('route_id') !== null ? (int) $this->validated('route_id') : null,
            model: $this->validated('model') !== null ? (string) $this->validated('model') : null,
        );
    }
}
