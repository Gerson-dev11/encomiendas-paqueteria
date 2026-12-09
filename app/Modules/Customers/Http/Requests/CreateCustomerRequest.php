<?php

declare(strict_types=1);

namespace App\Modules\Customers\Http\Requests;

use App\Modules\Customers\DTOs\CreateCustomerData;
use Illuminate\Foundation\Http\FormRequest;

final class CreateCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'min:2', 'max:150'],
            'phone' => ['required', 'string', 'min:6', 'max:32'],
            'dui' => ['nullable', 'string', 'max:32'],
            'country_id' => ['nullable', 'integer', 'exists:countries,id'],
            'email' => ['nullable', 'email', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function toDto(): CreateCustomerData
    {
        return new CreateCustomerData(
            fullName: (string) $this->validated('full_name'),
            phone: (string) $this->validated('phone'),
            dui: $this->validated('dui') !== null ? (string) $this->validated('dui') : null,
            countryId: $this->validated('country_id') !== null ? (int) $this->validated('country_id') : null,
            email: $this->validated('email') !== null ? (string) $this->validated('email') : null,
            address: $this->validated('address') !== null ? (string) $this->validated('address') : null,
            notes: $this->validated('notes') !== null ? (string) $this->validated('notes') : null,
        );
    }
}
