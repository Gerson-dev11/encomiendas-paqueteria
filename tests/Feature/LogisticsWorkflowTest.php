<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Modules\AccessControl\Models\Role;
use App\Modules\Auth\Services\PinPepperHasher;
use App\Modules\Geography\Models\Country;
use App\Modules\Logistics\Models\PackageCategory;
use Database\Seeders\LogisticsSeeder;
use Database\Seeders\RbacSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class LogisticsWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withCredentials();
        $this->seed([RbacSeeder::class, LogisticsSeeder::class]);
    }

    public function test_full_sv_to_us_flow_with_pricing_trip_completion_and_driver_isolation(): void
    {
        $cookieName = (string) config('security.cookie.name', 'enc_auth_token');
        $hasher = app(PinPepperHasher::class);

        $secretaryRole = Role::query()->where('name', 'secretaria')->firstOrFail();
        $driverRole = Role::query()->where('name', 'repartidor')->firstOrFail();

        $secretary = User::query()->create([
            'role_id' => $secretaryRole->id,
            'name' => 'Maria Secretaria',
            'email' => 'secretaria@encomiendas.test',
            'password' => $hasher->hash('Secretaria123!'),
            'is_active' => true,
        ]);

        $driver1 = User::query()->create([
            'role_id' => $driverRole->id,
            'name' => 'Juan Encomendista US',
            'email' => 'driver1@encomiendas.test',
            'password' => $hasher->hash('Driver123!'),
            'is_active' => true,
        ]);

        $driver2 = User::query()->create([
            'role_id' => $driverRole->id,
            'name' => 'Pedro Otro Camion',
            'email' => 'driver2@encomiendas.test',
            'password' => $hasher->hash('Driver123!'),
            'is_active' => true,
        ]);

        $sv = Country::query()->where('code', 'SV')->firstOrFail();
        $us = Country::query()->where('code', 'US')->firstOrFail();
        $congelado = PackageCategory::query()->where('code', 'congelado')->firstOrFail();
        $seco = PackageCategory::query()->where('code', 'seco')->firstOrFail();

        $secretaryCookie = $this->loginAndGetCookie($secretary->email, 'Secretaria123!');
        $driver1Cookie = $this->loginAndGetCookie($driver1->email, 'Driver123!');

        // 1. Secretaria sets global price per lb to $6.50
        $this->withUnencryptedCookie($cookieName, $secretaryCookie)
            ->putJson('/api/v1/settings/pricing', ['price_per_lb' => 6.50])
            ->assertOk()
            ->assertJsonPath('data.price_per_lb', 6.5);

        // 2. Secretaria creates customers (SV sender + US recipient)
        $senderId = $this->withUnencryptedCookie($cookieName, $secretaryCookie)
            ->postJson('/api/v1/customers', [
                'full_name' => 'Jose Perez',
                'phone' => '+50370001111',
                'dui' => '01234567-8',
                'country_id' => $sv->id,
            ])
            ->assertCreated()
            ->json('data.id');

        $recipientId = $this->withUnencryptedCookie($cookieName, $secretaryCookie)
            ->postJson('/api/v1/customers', [
                'full_name' => 'Luis Lopez',
                'phone' => '+13015550199',
                'country_id' => $us->id,
            ])
            ->assertCreated()
            ->json('data.id');

        // 3. Secretaria registers 2 packages: one in lb (congelado), one in kg (seco)
        $pkg1Response = $this->withUnencryptedCookie($cookieName, $secretaryCookie)
            ->postJson('/api/v1/packages', [
                'category_id' => $congelado->id,
                'sender_id' => $senderId,
                'recipient_id' => $recipientId,
                'origin_country_id' => $sv->id,
                'destination_country_id' => $us->id,
                'weight' => 10,
                'weight_unit' => 'lb',
                'description' => 'Queso y mariscos congelados',
            ])
            ->assertCreated();

        $this->assertEquals(65.0, (float) $pkg1Response->json('data.total_price'));
        $this->assertEquals($sv->id, $pkg1Response->json('data.current_country_id'));
        $pkg1Id = (int) $pkg1Response->json('data.id');

        $pkg2Response = $this->withUnencryptedCookie($cookieName, $secretaryCookie)
            ->postJson('/api/v1/packages', [
                'category_id' => $seco->id,
                'sender_id' => $senderId,
                'recipient_id' => $recipientId,
                'origin_country_id' => $sv->id,
                'destination_country_id' => $us->id,
                'weight' => 5,
                'weight_unit' => 'kg',
                'description' => 'Ropa y artesanias',
            ])
            ->assertCreated();

        $this->assertGreaterThan(11.0, (float) $pkg2Response->json('data.weight_lb'));
        $pkg2Id = (int) $pkg2Response->json('data.id');

        // 4. International trip SV -> US transitions to completado and moves packages to US
        $tripId = $this->withUnencryptedCookie($cookieName, $secretaryCookie)
            ->postJson('/api/v1/trips', [
                'type' => 'international',
                'origin_country_id' => $sv->id,
                'destination_country_id' => $us->id,
                'package_ids' => [$pkg1Id, $pkg2Id],
            ])
            ->assertCreated()
            ->json('data.id');

        foreach (['iniciado', 'en_camino', 'completado'] as $status) {
            $this->withUnencryptedCookie($cookieName, $secretaryCookie)
                ->patchJson("/api/v1/trips/{$tripId}/status", ['status' => $status])
                ->assertOk();
        }

        $this->assertDatabaseHas('packages', [
            'id' => $pkg1Id,
            'current_country_id' => $us->id,
            'status' => 'arrived_destination_country',
        ]);

        // 5. Secretaria creates US route with map points & assigns US trucks to drivers
        $usRouteId = $this->withUnencryptedCookie($cookieName, $secretaryCookie)
            ->postJson('/api/v1/routes', [
                'country_id' => $us->id,
                'name' => 'Ruta Virginia - Maryland',
                'points' => [
                    ['label' => 'Bodega Arlington', 'latitude' => 38.8816, 'longitude' => -77.0910, 'sequence_order' => 1],
                    ['label' => 'Silver Spring', 'latitude' => 38.9907, 'longitude' => -77.0261, 'sequence_order' => 2],
                ],
            ])
            ->assertCreated()
            ->json('data.id');

        $truck1Id = $this->withUnencryptedCookie($cookieName, $secretaryCookie)
            ->postJson('/api/v1/trucks', [
                'country_id' => $us->id,
                'driver_id' => $driver1->id,
                'route_id' => $usRouteId,
                'plate_number' => 'US-VA-101',
                'max_weight' => 15,
                'weight_unit' => 'lb',
                'max_packages' => 5,
            ])
            ->assertCreated()
            ->json('data.id');

        $truck2Id = $this->withUnencryptedCookie($cookieName, $secretaryCookie)
            ->postJson('/api/v1/trucks', [
                'country_id' => $us->id,
                'driver_id' => $driver2->id,
                'route_id' => $usRouteId,
                'plate_number' => 'US-VA-202',
                'max_weight' => 50,
                'weight_unit' => 'lb',
                'max_packages' => 10,
            ])
            ->assertCreated()
            ->json('data.id');

        // 6. Driver 1 CANNOT access Driver 2's truck
        auth()->forgetGuards();

        $this->withUnencryptedCookie($cookieName, $driver1Cookie)
            ->getJson("/api/v1/trucks/{$truck2Id}")
            ->assertForbidden()
            ->assertJsonPath('code', 'TRUCK_ACCESS_DENIED');

        // 7. Driver 1 exceeds weight capacity when loading both packages (10 lb + ~11.02 lb > 15 lb)
        $this->withUnencryptedCookie($cookieName, $driver1Cookie)
            ->postJson("/api/v1/trucks/{$truck1Id}/packages", [
                'package_ids' => [$pkg1Id, $pkg2Id],
            ])
            ->assertStatus(422)
            ->assertJsonPath('code', 'TRUCK_WEIGHT_CAPACITY_EXCEEDED');

        // 8. Driver 1 loads pkg1 (10 lb <= 15 lb) and starts assigned route
        $this->withUnencryptedCookie($cookieName, $driver1Cookie)
            ->postJson("/api/v1/trucks/{$truck1Id}/packages", [
                'package_ids' => [$pkg1Id],
            ])
            ->assertOk()
            ->assertJsonPath('data.loaded_count', 1);

        $localTripId = $this->withUnencryptedCookie($cookieName, $driver1Cookie)
            ->postJson("/api/v1/trucks/{$truck1Id}/start-route")
            ->assertCreated()
            ->assertJsonPath('data.status', 'iniciado')
            ->json('data.id');

        // 8b. Cannot start a duplicate local_delivery trip while one is already active
        $this->withUnencryptedCookie($cookieName, $driver1Cookie)
            ->postJson("/api/v1/trucks/{$truck1Id}/start-route")
            ->assertStatus(422)
            ->assertJsonPath('code', 'TRUCK_ACTIVE_TRIP_EXISTS');

        // 8c. Filter packages by search and unassigned_to_truck=true (driver1 only sees unassigned pkg2 in US)
        $filtered = $this->withUnencryptedCookie($cookieName, $driver1Cookie)
            ->getJson('/api/v1/packages?unassigned_to_truck=true&search=Luis');

        $filtered->assertOk();
        $filteredItems = $filtered->json('data.data');
        $this->assertCount(1, $filteredItems);
        $this->assertSame($pkg2Id, $filteredItems[0]['id']);

        // 9. Driver 1 completes local route -> package becomes delivered
        $this->withUnencryptedCookie($cookieName, $driver1Cookie)
            ->patchJson("/api/v1/trips/{$localTripId}/status", ['status' => 'en_camino'])
            ->assertOk();

        $this->withUnencryptedCookie($cookieName, $driver1Cookie)
            ->patchJson("/api/v1/trips/{$localTripId}/status", ['status' => 'completado'])
            ->assertOk();

        $this->assertDatabaseHas('packages', [
            'id' => $pkg1Id,
            'status' => 'delivered',
        ]);
    }

    public function test_database_seeder_is_idempotent(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        $this->assertSame(3, Role::query()->count());
        $this->assertSame(2, Country::query()->count());
        $this->assertSame(3, PackageCategory::query()->count());
        $this->assertSame(4, User::query()->count());
        $this->assertSame(2, \App\Modules\Fleet\Models\Truck::query()->count());
    }

    private function loginAndGetCookie(string $email, string $password): string
    {
        $cookieName = (string) config('security.cookie.name', 'enc_auth_token');

        $response = $this->postJson('/api/v1/auth/login', [
            'email' => $email,
            'password' => $password,
        ])->assertOk();

        return (string) $response->getCookie($cookieName, false)?->getValue();
    }
}
