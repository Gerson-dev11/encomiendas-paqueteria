<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\AccessControl\Models\Permission;
use App\Modules\AccessControl\Models\Role;
use Illuminate\Database\Seeder;

class RbacSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            // Customers
            'customers.view' => 'Ver clientes',
            'customers.manage' => 'Crear y administrar clientes',

            // Geography & Map Routes
            'routes.view' => 'Ver países y rutas en mapa',
            'routes.manage' => 'Crear y administrar rutas con puntos en mapa',

            // Packages & Pricing
            'packages.view' => 'Ver paquetes y clasificaciones',
            'packages.create' => 'Registrar paquetes con cálculo por libra',
            'settings.manage_pricing' => 'Configurar precio global por libra',

            // Trips
            'trips.view' => 'Ver viajes',
            'trips.manage' => 'Crear y administrar viajes internacionales y locales',
            'trips.update_status' => 'Actualizar estado de viajes asignados',

            // Fleet / Trucks
            'trucks.view_assigned' => 'Ver camión asignado y su carga',
            'trucks.load_packages' => 'Cargar paquetes al camión asignado según capacidad',
            'trucks.start_route' => 'Iniciar ruta asignada del camión',
            'trucks.manage_all' => 'Ver y administrar todos los camiones del sistema',

            // Users & RBAC
            'users.view' => 'Ver usuarios',
            'users.manage_permissions' => 'Asignar permisos extra a usuarios',
        ];

        $permissionIds = [];
        foreach ($permissions as $name => $description) {
            $permission = Permission::query()->updateOrCreate(
                ['name' => $name],
                ['description' => $description],
            );
            $permissionIds[$name] = $permission->id;
        }

        $allPermissionIds = array_values($permissionIds);

        // Admin: full access
        $adminRole = Role::query()->updateOrCreate(
            ['name' => (string) config('security.rbac.admin_role', 'admin')],
            ['description' => 'Administrador con acceso completo al sistema'],
        );
        $adminRole->permissions()->sync($allPermissionIds);

        // Secretaria: same full operational/admin access as admin
        $secretaryRole = Role::query()->updateOrCreate(
            ['name' => (string) config('security.rbac.secretary_role', 'secretaria')],
            ['description' => 'Secretaria con permisos administrativos y operativos completos'],
        );
        $secretaryRole->permissions()->sync($allPermissionIds);

        // Repartidor (Encomendista): strictly scoped to their assigned truck & route
        $driverRole = Role::query()->updateOrCreate(
            ['name' => (string) config('security.rbac.driver_role', 'repartidor')],
            ['description' => 'Repartidor/Encomendista con acceso únicamente a su camión y ruta asignada'],
        );
        $driverRole->permissions()->sync([
            $permissionIds['trucks.view_assigned'],
            $permissionIds['trucks.load_packages'],
            $permissionIds['trucks.start_route'],
            $permissionIds['trips.update_status'],
            $permissionIds['routes.view'],
        ]);
    }
}
