<?php

declare(strict_types=1);

namespace App\Modules\Customers\Http\Controllers;

use App\Modules\AccessControl\Attributes\Permission;
use App\Modules\Customers\Actions\CreateCustomerAction;
use App\Modules\Customers\Http\Requests\CreateCustomerRequest;
use App\Modules\Customers\Models\Customer;
use App\Shared\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class CustomerController
{
    #[Permission('customers.view')]
    public function index(Request $request): JsonResponse
    {
        $search = trim((string) $request->query('search', ''));

        $customers = Customer::query()
            ->select(['id', 'country_id', 'full_name', 'phone', 'dui', 'email', 'address', 'created_at'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($sub) use ($search): void {
                    $sub->where('full_name', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%")
                        ->orWhere('dui', 'like', "%{$search}%");
                });
            })
            ->orderByDesc('id')
            ->cursorPaginate(25);

        return ApiResponse::ok($customers);
    }

    #[Permission('customers.manage')]
    public function store(CreateCustomerRequest $request, CreateCustomerAction $action): JsonResponse
    {
        return ApiResponse::created(
            data: $action->execute($request->toDto()),
            message: 'Cliente registrado correctamente.',
        );
    }
}
