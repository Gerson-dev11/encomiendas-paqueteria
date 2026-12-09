<?php

declare(strict_types=1);

namespace App\Modules\Fleet\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

final class LoadTruckPackagesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'package_ids' => ['required', 'array', 'min:1', 'max:500'],
            'package_ids.*' => ['required', 'integer', 'exists:packages,id'],
        ];
    }

    /** @return list<int> */
    public function packageIds(): array
    {
        return array_map(
            static fn (mixed $id): int => (int) $id,
            $this->validated('package_ids'),
        );
    }
}
