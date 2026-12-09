<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Modules\AccessControl\Models\Role;
use App\Modules\Auth\Services\PinPepperHasher;
use App\Modules\Fleet\Models\Truck;
use App\Modules\Geography\Models\Country;
use App\Modules\Geography\Models\DeliveryRoute;
use App\Modules\Geography\Models\RoutePoint;
use App\Modules\Logistics\Services\WeightConverter;
use Illuminate\Database\Seeder;

/**
 * Seeder idempotente para entorno de desarrollo y MVP.
 *
 * Credenciales de prueba:
 * - Admin:         admin@encomiendas.local         / Admin1234!
 * - Secretaria:    secretaria@encomiendas.local    / Secretaria123!
 * - Repartidor SV: repartidor.sv@encomiendas.local / Repartidor123!
 * - Repartidor US: repartidor.us@encomiendas.local / Repartidor123!
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RbacSeeder::class,
            LogisticsSeeder::class,
        ]);

        $hasher = app(PinPepperHasher::class);
        $converter = app(WeightConverter::class);

        $adminRole = Role::query()->where('name', (string) config('security.rbac.admin_role', 'admin'))->firstOrFail();
        $secretaryRole = Role::query()->where('name', (string) config('security.rbac.secretary_role', 'secretaria'))->firstOrFail();
        $driverRole = Role::query()->where('name', (string) config('security.rbac.driver_role', 'repartidor'))->firstOrFail();

        $sv = Country::query()->where('code', 'SV')->firstOrFail();
        $us = Country::query()->where('code', 'US')->firstOrFail();

        // 1. Users (idempotent via firstOrCreate)
        User::query()->firstOrCreate(
            ['email' => 'admin@encomiendas.local'],
            [
                'role_id' => $adminRole->id,
                'name' => 'Administrador Principal',
                'password' => $hasher->hash('Admin1234!'),
                'is_active' => true,
            ],
        );

        User::query()->firstOrCreate(
            ['email' => 'secretaria@encomiendas.local'],
            [
                'role_id' => $secretaryRole->id,
                'name' => 'Secretaria Operativa',
                'password' => $hasher->hash('Secretaria123!'),
                'is_active' => true,
            ],
        );

        $driverSv = User::query()->firstOrCreate(
            ['email' => 'repartidor.sv@encomiendas.local'],
            [
                'role_id' => $driverRole->id,
                'name' => 'Carlos Repartidor SV',
                'password' => $hasher->hash('Repartidor123!'),
                'is_active' => true,
            ],
        );

        $driverUs = User::query()->firstOrCreate(
            ['email' => 'repartidor.us@encomiendas.local'],
            [
                'role_id' => $driverRole->id,
                'name' => 'Juan Encomendista US',
                'password' => $hasher->hash('Repartidor123!'),
                'is_active' => true,
            ],
        );

        // 2. Routes & Real Map Points (SV & US)
        $svRoute = DeliveryRoute::query()->firstOrCreate(
            ['country_id' => $sv->id, 'name' => 'Ruta San Salvador - Comalapa'],
            [
                'description' => 'Recolección central en San Salvador hacia bodega aeropuerto',
                'is_active' => true,
            ],
        );

        $svPoints = [
            ['sequence_order' => 1, 'label' => 'Bodega Col. Escalón', 'address' => 'Paseo General Escalón, San Salvador', 'latitude' => 13.7028000, 'longitude' => -89.2361000],
            ['sequence_order' => 2, 'label' => 'Centro Santa Tecla', 'address' => '2a Calle Poniente, Santa Tecla', 'latitude' => 13.6769000, 'longitude' => -89.2797000],
            ['sequence_order' => 3, 'label' => 'Hub Aeropuerto Comalapa', 'address' => 'Autopista a Comalapa, San Luis Talpa', 'latitude' => 13.4409000, 'longitude' => -89.0557000],
        ];

        foreach ($svPoints as $point) {
            RoutePoint::query()->firstOrCreate(
                ['route_id' => $svRoute->id, 'sequence_order' => $point['sequence_order']],
                $point,
            );
        }

        $usRoute = DeliveryRoute::query()->firstOrCreate(
            ['country_id' => $us->id, 'name' => 'Ruta DMV Virginia - Maryland'],
            [
                'description' => 'Distribución de encomiendas en zona metropolitana DC',
                'is_active' => true,
            ],
        );

        $usPoints = [
            ['sequence_order' => 1, 'label' => 'Bodega Arlington VA', 'address' => '1200 N Glebe Rd, Arlington, VA', 'latitude' => 38.8816000, 'longitude' => -77.0910000],
            ['sequence_order' => 2, 'label' => 'Silver Spring MD', 'address' => '8500 Fenton St, Silver Spring, MD', 'latitude' => 38.9907000, 'longitude' => -77.0261000],
            ['sequence_order' => 3, 'label' => 'Hyattsville MD', 'address' => '3500 East-West Hwy, Hyattsville, MD', 'latitude' => 38.9693000, 'longitude' => -76.9562000],
        ];

        foreach ($usPoints as $point) {
            RoutePoint::query()->firstOrCreate(
                ['route_id' => $usRoute->id, 'sequence_order' => $point['sequence_order']],
                $point,
            );
        }

        // 3. Active Trucks assigned to SV and US drivers
        $svCap = $converter->toBothUnits(1500, 'lb');
        Truck::query()->firstOrCreate(
            ['plate_number' => 'SV-C100-01'],
            [
                'country_id' => $sv->id,
                'driver_id' => $driverSv->id,
                'route_id' => $svRoute->id,
                'model' => 'Isuzu NQR 2024',
                'max_weight_lb' => round($svCap['lb'], 2),
                'max_weight_kg' => round($svCap['kg'], 2),
                'max_packages' => 150,
                'is_active' => true,
            ],
        );

        $usCap = $converter->toBothUnits(2000, 'lb');
        Truck::query()->firstOrCreate(
            ['plate_number' => 'US-VA-2001'],
            [
                'country_id' => $us->id,
                'driver_id' => $driverUs->id,
                'route_id' => $usRoute->id,
                'model' => 'Ford E-450 Box Truck',
                'max_weight_lb' => round($usCap['lb'], 2),
                'max_weight_kg' => round($usCap['kg'], 2),
                'max_packages' => 200,
                'is_active' => true,
            ],
        );

        $this->command?->info('=== Credenciales de prueba sembradas ===');
        $this->command?->info('Admin:         admin@encomiendas.local         / Admin1234!');
        $this->command?->info('Secretaria:    secretaria@encomiendas.local    / Secretaria123!');
        $this->command?->info('Repartidor SV: repartidor.sv@encomiendas.local / Repartidor123!');
        $this->command?->info('Repartidor US: repartidor.us@encomiendas.local / Repartidor123!');
    }
}
