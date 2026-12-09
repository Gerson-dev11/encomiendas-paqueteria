<?php

declare(strict_types=1);

namespace App\Modules\Logistics\Http\Requests;

use App\Modules\Logistics\Enums\TripStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

final class UpdateTripStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'status' => ['required', 'string', Rule::enum(TripStatus::class)],
        ];
    }

    public function targetStatus(): TripStatus
    {
        return TripStatus::from((string) $this->validated('status'));
    }
}
