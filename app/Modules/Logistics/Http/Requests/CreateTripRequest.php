<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Http\Requests;

use App\Models\User;
use App\Modules\Logistics\DTOs\CreateTripData;
use App\Modules\Logistics\Enums\TripType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class CreateTripRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'type' => ['required', 'string', Rule::enum(TripType::class)],
            'origin_country_id' => ['required', 'integer', 'exists:countries,id'],
            'destination_country_id' => ['required', 'integer', 'exists:countries,id'],
            'truck_id' => ['nullable', 'integer', 'exists:trucks,id'],
            'route_id' => ['nullable', 'integer', 'exists:routes,id'],
            'package_ids' => ['sometimes', 'array', 'max:1000'],
            'package_ids.*' => ['required', 'integer', 'exists:packages,id'],
        ];
    }

    public function toDto(): CreateTripData
    {
        /** @var User $actor */
        $actor = $this->user();

        /** @var list<int> $packageIds */
        $packageIds = array_map(
            static fn (mixed $id): int => (int) $id,
            $this->validated('package_ids') ?? [],
        );

        return new CreateTripData(
            type: TripType::from((string) $this->validated('type')),
            originCountryId: (int) $this->validated('origin_country_id'),
            destinationCountryId: (int) $this->validated('destination_country_id'),
            createdByUserId: $actor->id,
            truckId: $this->validated('truck_id') !== null ? (int) $this->validated('truck_id') : null,
            routeId: $this->validated('route_id') !== null ? (int) $this->validated('route_id') : null,
            packageIds: $packageIds,
        );
    }
}
