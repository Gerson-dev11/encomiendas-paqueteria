<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Http\Requests;

use App\Modules\Logistics\DTOs\CreatePackageData;
use Illuminate\Foundation\Http\FormRequest;

final class CreatePackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'category_id' => ['required', 'integer', 'exists:package_categories,id'],
            'sender_id' => ['required', 'integer', 'exists:customers,id'],
            'recipient_id' => ['required', 'integer', 'exists:customers,id'],
            'origin_country_id' => ['required', 'integer', 'exists:countries,id'],
            'destination_country_id' => ['required', 'integer', 'exists:countries,id'],
            'weight' => ['required', 'numeric', 'gt:0'],
            'weight_unit' => ['required', 'string', 'in:lb,kg'],
            'description' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function toDto(): CreatePackageData
    {
        return new CreatePackageData(
            categoryId: (int) $this->validated('category_id'),
            senderId: (int) $this->validated('sender_id'),
            recipientId: (int) $this->validated('recipient_id'),
            originCountryId: (int) $this->validated('origin_country_id'),
            destinationCountryId: (int) $this->validated('destination_country_id'),
            weight: (float) $this->validated('weight'),
            weightUnit: (string) $this->validated('weight_unit'),
            description: $this->validated('description') !== null ? (string) $this->validated('description') : null,
        );
    }
}
