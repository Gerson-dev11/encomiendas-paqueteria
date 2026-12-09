<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Modules\AccessControl\Models\Role;
use App\Modules\Auth\Services\PinPepperHasher;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RbacSeeder::class,
            LogisticsSeeder::class,
        ]);

        $adminRole = Role::query()
            ->where('name', (string) config('security.rbac.admin_role', 'admin'))
            ->first();

        if ($adminRole !== null) {
            $hasher = app(PinPepperHasher::class);

            User::query()->updateOrCreate(
                ['email' => 'admin@encomiendas.local'],
                [
                    'role_id' => $adminRole->id,
                    'name' => 'Administrador Principal',
                    'password' => $hasher->hash('Admin1234!'),
                    'is_active' => true,
                ],
            );
        }
    }
}
