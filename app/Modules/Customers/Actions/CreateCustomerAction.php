<?php

declare(strict_types=1);

namespace App\Modules\Customers\Actions;

use App\Modules\Customers\DTOs\CreateCustomerData;
use App\Modules\Customers\Models\Customer;

final class CreateCustomerAction
{
    public function execute(CreateCustomerData $data): Customer
    {
        return Customer::query()->create([
            'full_name' => trim($data->fullName),
            'phone' => trim($data->phone),
            'dui' => $data->dui !== null ? trim($data->dui) : null,
            'country_id' => $data->countryId,
            'email' => $data->email !== null ? mb_strtolower(trim($data->email)) : null,
            'address' => $data->address !== null ? trim($data->address) : null,
            'notes' => $data->notes,
        ]);
    }
}
