<?php

declare(strict_types=1);

namespace App\Modules\Geography\Http\Requests;

use App\Modules\Geography\DTOs\CreateRouteData;
use Illuminate\Foundation\Http\FormRequest;

final class CreateRouteRequest extends FormRequest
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
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'description' => ['nullable', 'string', 'max:1000'],
            'points' => ['required', 'array', 'min:1'],
            'points.*.label' => ['required', 'string', 'max:120'],
            'points.*.address' => ['nullable', 'string', 'max:255'],
            'points.*.latitude' => ['required', 'numeric', 'between:-90,90'],
            'points.*.longitude' => ['required', 'numeric', 'between:-180,180'],
            'points.*.sequence_order' => ['sometimes', 'integer', 'min:1'],
        ];
    }

    public function toDto(): CreateRouteData
    {
        /** @var list<array{label: string, address?: string|null, latitude: float, longitude: float, sequence_order?: int}> $points */
        $points = array_map(
            static fn (array $point): array => [
                'label' => (string) $point['label'],
                'address' => isset($point['address']) ? (string) $point['address'] : null,
                'latitude' => (float) $point['latitude'],
                'longitude' => (float) $point['longitude'],
                'sequence_order' => isset($point['sequence_order']) ? (int) $point['sequence_order'] : null,
            ],
            $this->validated('points'),
        );

        return new CreateRouteData(
            countryId: (int) $this->validated('country_id'),
            name: (string) $this->validated('name'),
            description: $this->validated('description') !== null ? (string) $this->validated('description') : null,
            points: $points,
        );
    }
}
